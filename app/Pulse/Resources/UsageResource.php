<?php

namespace App\Pulse\Resources;

use App\Http\Resources\Pulse\PulseResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Recorders\SlowRequests;
use Laravel\Pulse\Recorders\UserJobs;
use Laravel\Pulse\Recorders\UserRequests;

class UsageResource extends PulseResource {
    private const USAGE_TYPES = [
        'requests' => 'user_request',
        'slow_requests' => 'slow_user_request',
        'jobs' => 'user_job',
    ];

    public string $usage = 'requests';

    public function toArray(Request $request): array {
        $validated = $request->validate([
            'usage' => ['sometimes', 'string', Rule::in(array_keys(self::USAGE_TYPES))],
        ]);

        $type = $validated['usage'] ?? $this->type ?? $this->usage;

        [$userRequestCounts, $time, $runAt] = $this->remember(
            function () use ($type) {
                $counts = $this->aggregate(
                    self::USAGE_TYPES[$type],
                    'count',
                    limit: 10,
                );

                $users = Pulse::resolveUsers($counts->pluck('key'));

                return $counts->map(fn ($row) => (object) [
                    'key' => $row->key,
                    'user' => $users->find($row->key),
                    'count' => (int) $row->count,
                ]);
            },
            $type
        );

        return [
            'usage' => [
                'time' => $time,
                'runAt' => $runAt,
                $this->mergeWhen(config('pulse-api.include_config'), [
                    'userRequestsConfig' => Config::get('pulse.recorders.' . UserRequests::class),
                    'slowRequestsConfig' => Config::get('pulse.recorders.' . SlowRequests::class),
                    'jobsConfig' => Config::get('pulse.recorders.' . UserJobs::class),
                ]),
                'userRequestCounts' => $userRequestCounts,
            ],
        ];
    }
}
