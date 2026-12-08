<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Device;
use App\Models\Playlist;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class SignageDashboard
{
    public function data(): array
    {
        $workspace = app(WorkspaceService::class);
        $companyId = $workspace->companyId();
        $all = $workspace->isAllCompanies();
        // Null only grants global reads for an authenticated super-admin in All Companies.
        $scope = fn (Builder $query) => $companyId !== null ? $query->where('company_id', $companyId) : ($all ? $query : $query->whereRaw('1 = 0'));
        $now = CarbonImmutable::now('UTC');
        $data = ['workspaceName' => $workspace->company()?->name ?? ($all ? 'Semua Perusahaan' : 'Workspace belum tersedia'), 'allCompanies' => $all,
            'deviceStats' => null, 'recentDevices' => collect(), 'activePlaylists' => null, 'scheduleStats' => null,
            'scheduled' => null, 'scheduledWindow' => null, 'transition' => null, 'latestActivities' => collect(), 'asOf' => $now];
        if (Gate::allows('devices.view')) {
            $devices = $scope(Device::query())->withCount('activeCredentials');
            $stats = ['total' => 0, 'online' => 0, 'offline' => 0, 'pending' => 0, 'other' => 0];
            foreach ((clone $devices)->cursor() as $device) {
                $stats['total']++;
                $key = match ($device->connectionStatus()) {
                    'Online' => 'online', 'Offline', 'Never connected' => 'offline', 'Pending' => 'pending', default => 'other'
                };
                $stats[$key]++;
            }
            $data['deviceStats'] = $stats;
            $data['recentDevices'] = $devices->orderByDesc('last_seen_at')->orderBy('id')->limit(6)->get();
        }
        if (Gate::allows('playlists.view')) {
            $data['activePlaylists'] = $scope(Playlist::query())->where('is_active', true)->count();
        }
        if (Gate::allows('scheduler.view') && Gate::allows('playlists.view')) {
            $resolver = app(ScheduleResolver::class);
            $clock = app(ScheduleClock::class);
            $companies = $all ? Company::query()->where('is_active', true)->pluck('id') : collect($companyId ? [$companyId] : []);
            $stats = ['active' => 0, 'upcoming' => 0];
            $until = $now->addDays(7);
            foreach ($companies as $id) {
                $schedules = $resolver->eligible($id);
                foreach ($schedules as $schedule) {
                    if ($clock->activeAt($schedule, $now)) {
                        $stats['active']++;
                    } elseif (collect($clock->occurrences($schedule, $now, $until))->contains(fn ($interval) => $interval['start']->gt($now))) {
                        $stats['upcoming']++;
                    }
                }
                if (! $all) {
                    // Per-device schedules and persistent assignments depend on each player's plan.
                    $shared = $schedules->filter(fn ($schedule) => $schedule->target_type === 'all' && $schedule->playback_mode !== 'persistent');
                    $segments = $resolver->timelineForSchedules($shared, $now, $until);
                    $data['scheduled'] = $segments[0]['schedule'] ?? null;
                    $data['transition'] = $segments[1]['start'] ?? null;
                    if ($data['scheduled']) {
                        $data['scheduledWindow'] = collect($clock->occurrences($data['scheduled'], $now, $now->addSecond()))->first();
                    }
                }
            }
            $data['scheduleStats'] = $stats;
        }
        if (Gate::allows('activity_logs.view')) {
            $data['latestActivities'] = $scope(ActivityLog::query())->with('user')->latest()->limit(5)->get();
        }

        return $data;
    }
}
