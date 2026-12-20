<?php

namespace App\Http\Resources\Pulse;

use Illuminate\Http\Request;

class DashboardResource extends PulseResource {
    public function toArray(Request $request): array {
        $resources = config('pulse-api.resources');

        $result = collect($resources)->mapWithKeys(function (string $resource, string $_) use ($request) {
            return (new $resource(null, $this->period))->toArray($request);
        });

        return $result->toArray();
    }
}
