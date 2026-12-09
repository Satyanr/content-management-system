import { orderedManifest, itemDuration, positive } from './vendor/studio-playback.js';
// A video can report buffered data while its decoder has stopped advancing.
export function videoReady(entry, now=performance.now()) {
    const node=entry?.node;
    if(entry?.failed)return 'error';
    if(node?.ended && node.currentTime>0)return 'ended';
    if(!node || node.readyState<3 || node.paused || node.seeking){if(entry)entry.progress=null;return false;}
    const previous=entry.progress, elapsed=previous ? now-previous.at : 0;
    const stalled=previous && elapsed>=0 && elapsed<=1000 && Math.abs(node.currentTime-previous.time)<0.001 ? previous.stalled+elapsed : 0;
    entry.progress={at:now,time:node.currentTime,stalled};
    // Do not credit a frozen frame as playback while waiting for the failure deadline.
    return stalled>=8000 ? 'error' : stalled<250;
}
// Device-only sequencing: shared Preview keeps its independent, quota-free clock.
export class DevicePlayback {
    constructor(manifest,{bridge,renderer,onChange=()=>{},ready=()=>false,now=()=>performance.now(),raf=fn=>requestAnimationFrame(fn),cancel=id=>cancelAnimationFrame(id),context={},nativeVideo=false}={}){
        Object.assign(this,{manifest:orderedManifest(manifest),bridge,renderer,onChange,ready,now,raf,cancel,context,nativeVideo});this.metadata={};this.tracks=new Map();this.time=0;this.previous=null;this.pageIndex=0;this.state='Ready';this.frame=null;this.dead=false;this.queue=Promise.resolve();
    }
    setMetadata(src,info){this.metadata[src]=info;}
    play(){this.state='Playing';this.previous=this.now();this.schedule();}
    schedule(){if(this.dead || this.frame!==null)return;this.frame=this.raf(()=>{this.frame=null;this.queue=this.queue.then(()=>this.step()).catch(()=>{this.state='Paused';const page=this.manifest.pages[this.pageIndex];if(!this.dead && page)this.onChange({...this.snapshot(page),error:'ledger_unavailable'});});this.queue.finally(()=>{if(this.state==='Playing')this.schedule();});});}
    async finish(track,status,reason){if(!track.session)return;const result=await this.bridge.finish({id:track.session,status,reason,actual_played_ms:Math.floor(track.played)});if(!result.ok)throw Error(result.error);track.session=null;}
    async next(track,zone,page){
        if(this.dead || track.unplayable)return;
        if(track.failed.size+track.exhausted.size>=zone.items.length){track.unplayable=true;track.firstPassDone=true;return;}
        for(let n=0;n<zone.items.length;n++){
            if(track.index>=zone.items.length)track.firstPassDone=true;
            const index=track.index++ % zone.items.length,item=zone.items[index];
            if(!item.available || track.failed.has(item.id) || track.exhausted.has(item.id))continue;
            const measured = this.metadata[item.src];
            const nativeAuto = this.nativeVideo && item.type==='video' && item.duration===null;
            const duration = nativeAuto ? positive(measured?.duration) : itemDuration(item,this.metadata);
            if(duration===null){if(this.metadata[item.src]?.status==='error'){
                track.failed.add(item.id);const result=await this.bridge.begin({itemId:item.id,pageId:page.id,zoneId:zone.id,durationMs:null});if(!result.ok)throw Error(result.error);if(result.value){const ended=await this.bridge.finish({id:result.value,status:'failed',reason:'metadata_error',actual_played_ms:0});if(!ended.ok)throw Error(ended.error);}
            }else if(page.durationMode==='content'){track.index--;return;}continue;}
            const expected = Math.max(1,Math.round(duration*1000));
            const result=await this.bridge.begin({itemId:item.id,pageId:page.id,zoneId:zone.id,durationMs:expected});
            if(!result.ok)throw Error(result.error);if(!result.value){track.exhausted.add(item.id);continue;}
            Object.assign(track,{item,session:result.value,played:0,expected,nativeAuto,checkpoint:0,wasReady:false,unready:0,cycle:track.cycle+1});return;
        }
        if(track.index>=zone.items.length)track.firstPassDone=true;
        if(page.durationMode==='content')track.unplayable=true;
    }
    snapshot(page){return {state:this.state,page,seekVersion:0,time:this.time/1000,windows:page.zones.filter(z=>z.visible).map(zone=>{
        const track=this.tracks.get(zone.id),held=!track?.item && track?.last;
        const item=track?.item ?? held?.item ?? null;
        return {zone,item,state:item?'ready':'empty',localTime:(held?.played ?? track?.played ?? 0)/1000,cycle:held?.cycle ?? track?.cycle ?? 0,held:!!held};
    })};}
    async step(){
        if(this.dead || !this.manifest.pages.length)return;const now=this.now(),gap=now-(this.previous??now),dt=gap>1000?0:Math.max(0,gap);this.previous=now;
        let page=this.manifest.pages[this.pageIndex];
        const content=page.durationMode==='content',remaining=content?Infinity:Math.max(0,page.duration*1000-this.time);
        const visible = page.zones.filter(zone=>zone.visible);
        for(const zone of visible){
            let track=this.tracks.get(zone.id);if(!track){track={index:0,item:null,session:null,played:0,cycle:0,failed:new Set(),exhausted:new Set()};this.tracks.set(zone.id,track);}
            if(track.item){
                const info=this.ready(zone.id,track.item);track.unready=info===true || info==='ended'?0:track.unready+dt;
                const timedOut=track.unready>=8000,failed=info==='error' || this.metadata[track.item.src]?.status==='error' || timedOut;
                if(failed){track.failed.add(track.item.id);await this.finish(track,'failed',timedOut?'playback_timeout':'decode_error');track.item=null;}
                else{
                    if(info===true && track.wasReady)track.played+=Math.min(dt,remaining,Math.max(0,track.expected-track.played));track.wasReady=info===true;
                    if(info==='ended' || (!track.nativeAuto && track.played>=track.expected)){
                        track.played=track.expected;
                        await this.finish(track,'completed','duration_complete');
                        if(content)track.last={item:track.item,cycle:track.cycle,played:track.played};
                        track.item=null;
                    }
                    else if(track.played-track.checkpoint>=1000){const result=await this.bridge.checkpoint({id:track.session,actual_played_ms:Math.floor(track.played)});if(!result.ok)throw Error(result.error);track.checkpoint=track.played;}
                }
            }
            if(!track.item && track.index>=zone.items.length)track.firstPassDone=true;
        }
        this.time+=dt;
        const finished = content ? this.manifest.pages.length>1 && visible.every(zone=>this.tracks.get(zone.id)?.firstPassDone) &&
            (this.time>=1000 || [...this.tracks.values()].some(track=>track.last)) : this.time>=page.duration*1000;
        if(finished){
            for(const track of this.tracks.values())await this.finish(track,'interrupted','page_transition');
            this.tracks.clear();this.time=0;this.pageIndex=(this.pageIndex+1)%this.manifest.pages.length;page=this.manifest.pages[this.pageIndex];
        } else {
            for(const zone of visible){
                const track=this.tracks.get(zone.id);
                if(!track.item)await this.next(track,zone,page);
            }
        }
        if(!this.dead)this.onChange({...this.snapshot(page),quotaEmpty:page.zones.filter(z=>z.visible).every(z=>{const t=this.tracks.get(z.id);return t && t.exhausted.size>=z.items.length;})});
    }
    async destroy(){this.dead=true;if(this.frame!==null)this.cancel(this.frame);await this.queue;for(const track of this.tracks.values())await this.finish(track,'interrupted','playlist_transition');this.tracks.clear();}
}
