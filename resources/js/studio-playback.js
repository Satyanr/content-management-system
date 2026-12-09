// One playlist clock; all Page/Window/item positions are derived, never independently timed.
export const positive = value => Number.isFinite(Number(value)) && Number(value) > 0 ? Number(value) : null;
export function itemDuration(item, metadata = {}) {
    if (positive(item.duration)) return Number(item.duration);
    if (item.type === 'image') return 10;
    if (item.type !== 'video') return null;
    const info = metadata[item.src];
    if (info?.status === 'error') return null;
    return positive(info?.duration) || positive(item.knownDuration);
}
function windowSequence(zone, metadata, content) {
    const items = content ? zone.items.filter(item => item.available && metadata[item.src]?.status !== 'error') : zone.items;
    const entries = items.map(item => ({ item, duration: itemDuration(item, metadata) }));
    return { entries: entries.filter(entry => entry.duration !== null), pending: entries.some(({item, duration}) =>
        duration === null && item.available && item.type === 'video' && metadata[item.src]?.status !== 'error') };
}
export function orderedManifest(input, metadata = {}) {
    const order = (a,b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id;
    const pages = [...(input.pages || [])].sort(order).filter(p => p.durationMode === 'content' || positive(p.duration));
    let start = 0;
    const ordered = pages.map(page => {
        const zones = [...page.zones].sort((a,b) => a.z_index-b.z_index || a.id-b.id)
            .map(zone => ({ ...zone, items: [...zone.items].sort(order) }));
        let duration = Number(page.duration), durationPending = false;
        if (page.durationMode === 'content') {
            const tracks = zones.filter(zone => zone.visible).map(zone => windowSequence(zone, metadata, true));
            const longest = Math.max(0, ...tracks.map(track => track.entries.reduce((sum, entry) => sum + entry.duration, 0)));
            durationPending = tracks.some(track => track.pending);
            duration = durationPending ? Math.max(longest, positive(page.duration) ?? 1) : longest || 1;
        }
        const next = { ...page, zones, duration, durationPending, start };
        start += duration;
        return next;
    });
    return { ...input, pages: ordered, totalDuration: start };
}
export function pageAt(manifest, time) {
    const pages=manifest.pages;
    if (!pages.length) return null;
    const bounded=Math.max(0,Math.min(time,Math.max(0,manifest.totalDuration-0.000001)));
    const page=pages.find(p=>bounded<p.start+Number(p.duration)) || pages.at(-1);
    return {page,localTime:bounded-page.start};
}
export function windowAt(zone, time, metadata = {}, content = false) {
    if (!zone.visible || !zone.items.length) return {zone,state:'empty',item:null};
    const { entries: sequence, pending } = windowSequence(zone, metadata, content);
    const total=sequence.reduce((n,x)=>n+x.duration,0);
    if (!total) return {zone,state:pending?'loading':'error',item:null,message:zone.items.map(i=>metadata[i.src]?.message).find(Boolean) || 'Media unavailable / Unknown duration'};
    const cycle=Math.floor(Math.max(0,time)/total);
    let position=((time%total)+total)%total;
    for (const entry of sequence) {
        if (position<entry.duration) return {zone,state:entry.item.available && metadata[entry.item.src]?.status!=='error'?'ready':'error',...entry,message:metadata[entry.item.src]?.message,localTime:position,cycle};
        position-=entry.duration;
    }
    return {zone,state:'empty',item:null};
}
export function trackSegments(zone, page, metadata, from, to, limit=600, windowOffset=0) {
    const content = page.durationMode === 'content';
    const { entries: sequence, pending } = windowSequence(zone, metadata, content);
    const cycle=sequence.reduce((n,x)=>n+x.duration,0), segments=[];
    if (!cycle) return {pending,segments};
    const phase = windowOffset % cycle;
    let at = Math.floor((Math.max(0, from-page.start) + phase) / cycle) * cycle - phase;
    const end=Math.min(Number(page.duration),to-page.start);
    while (at<end && segments.length<limit) {
        for (const entry of sequence) {
            const start = Math.max(0, at);
            const duration = Math.min(at + entry.duration, Number(page.duration)) - start;
            if (duration>0 && start+duration>from-page.start && start<end) segments.push({...entry,start:page.start+start,duration,key:entry.item.id+'-'+at});
            at+=entry.duration;
            if (at>=end || segments.length>=limit) break;
        }
    }
    return {pending,segments};
}
export class PlaybackEngine {
    constructor(manifest,{now=()=>performance.now(),raf=fn=>requestAnimationFrame(fn),cancel=id=>cancelAnimationFrame(id),onChange=()=>{}}={}) {
        this.input=manifest;this.manifest=orderedManifest(manifest);this.now=now;this.raf=raf;this.cancel=cancel;this.onChange=onChange;
        this.time=0;this.windowOffset=0;this.state='Ready';this.loop=true;this.metadata={};this.frame=null;this.seekVersion=0;
    }
    snapshot() {
        const located=pageAt(this.manifest,this.time);
        return {time:this.time,total:this.manifest.totalDuration,state:this.state,loop:this.loop,seekVersion:this.seekVersion,windowOffset:this.windowOffset,
            page:located?.page ?? null,pageTime:located?.localTime ?? 0,
            windows:located?located.page.zones.filter(z=>z.visible).map(zone=>located.page.durationPending
                ? { zone, state:'loading', item:null }
                : windowAt(zone,located.localTime+this.windowOffset,this.metadata,located.page.durationMode==='content')):[]};
    }
    emit() { const result=this.snapshot();this.onChange(result);return result; }
    clock() {
        if (this.state!=='Playing') return;
        let time=this.anchorTime+(this.now()-this.anchorNow)/1000;
        const current = pageAt(this.manifest, this.time)?.page;
        const pending = this.manifest.pages.find(page => page.durationPending && page.start >= this.time && page.start <= time);
        if (current?.durationPending || pending) {
            this.time = current?.durationPending ? this.time : pending.start;
            this.anchorTime = this.time;
            this.anchorNow = this.now();
            return;
        }
        const total=this.manifest.totalDuration;
        if (!total) {this.time=0;this.state='Ended';return;}
        if (time>=total) {
            if (this.loop) {
                const wrapped = time % total;
                if (this.manifest.pages.length === 1 && current?.durationMode === 'content') this.windowOffset += time - wrapped;
                else this.seekVersion++;
                time=wrapped;this.anchorTime=time;this.anchorNow=this.now();
            }
            else {time=total;this.state='Ended';}
        }
        this.time=Math.max(0,time);
    }
    step() {this.clock();return this.emit();}
    schedule() {
        if (this.frame!==null || this.state!=='Playing') return;
        this.frame=this.raf(()=>{this.frame=null;this.step();this.schedule();});
    }
    clearFrame() {if(this.frame!==null)this.cancel(this.frame);this.frame=null;}
    play() {
        if (this.state==='Playing') {this.emit();return;}
        if (this.time>=this.manifest.totalDuration){this.time=0;this.windowOffset=0;this.seekVersion++;}
        this.anchorTime=this.time;this.anchorNow=this.now();this.state='Playing';this.emit();this.schedule();
    }
    pause() {this.clock();this.clearFrame();if(this.state!=='Ended')this.state='Paused';this.emit();}
    stop() {this.clearFrame();this.time=0;this.windowOffset=0;this.state='Ready';this.seekVersion++;this.emit();}
    seek(time) {
        const running=this.state==='Playing';this.clearFrame();this.state='Seeking';this.emit();
        this.time=Math.max(0,Math.min(Number(time)||0,this.manifest.totalDuration));this.windowOffset=0;this.anchorTime=this.time;this.anchorNow=this.now();this.seekVersion++;
        this.state=running && this.time<this.manifest.totalDuration?'Playing':this.time===this.manifest.totalDuration?'Ended':'Paused';
        this.emit();this.schedule();
    }
    nextPage(direction=1) {
        const current=pageAt(this.manifest,this.time)?.page;
        const index=this.manifest.pages.findIndex(p=>p.id===current?.id);
        const next=this.manifest.pages[index+direction];
        this.seek(next?next.start:direction<0?0:this.loop?0:this.manifest.totalDuration);
    }
    setLoop(loop) {this.loop=!!loop;this.emit();}
    setMetadata(src,info) {
        this.metadata={...this.metadata,[src]:info};
        if (this.manifest.pages.some(page => page.durationMode === 'content')) {
            const position = pageAt(this.manifest, this.time);
            this.manifest = orderedManifest(this.input, this.metadata);
            const page = this.manifest.pages.find(page => page.id === position?.page.id);
            if (page) {
                this.time = this.state === 'Ended' ? this.manifest.totalDuration
                    : page.start + Math.min(position.localTime, Math.max(0, page.duration-0.000001));
                this.anchorTime = this.time;
                this.anchorNow = this.now();
            }
        }
        this.emit();
    }
    destroy() {this.clearFrame();this.onChange=()=>{};}
}
