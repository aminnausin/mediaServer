<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Jobs\Proxy\AsyncPlausibleEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Octane\Facades\Octane;

class PlausibleProxyController extends Controller {
    const EVENT_CONTENT_TYPE = 'application/json';

    public function script(): Response {
        $scriptUrl = config('services.plausible.url');
        if (! $scriptUrl) {
            abort(404);
        }

        $script = Cache::remember('plausible-script', now()->addHours(24), function () use ($scriptUrl) {
            $request = Http::when(
                app()->environment('local'),
                fn ($request) => $request->withOptions(['verify' => false]),
            );

            $response = $request->get($scriptUrl);
            if (! $response->successful()) {
                throw new \RuntimeException('Failed to fetch Plausible script');
            }

            return $response->body();
        });

        return response($script, 200, [
            'Content-Type' => 'application/javascript',
            'Cache-Control' => 'public, max-age=2592000', // 3d cache
        ]);
    }

    public function event(Request $request): Response {
        $baseUrl = config('services.plausible.domain');
        if (! $baseUrl) {
            abort(404);
        }

        $size = (int) $request->header('Content-Length');
        if ($size > 2048) {
            abort(413);
        }

        $body = $request->getContent();
        $headers = [
            'User-Agent' => $request->userAgent(),
            'X-Forwarded-For' => $request->ip(),
            'Content-Type' => 'application/json',
        ];

        match (config('services.plausible.mode', 'queue')) {
            'after_response' => AsyncPlausibleEvent::dispatchAfterResponse($body, $headers),
            'concurrent' => Octane::concurrently([
                fn () => rescue(fn () => AsyncPlausibleEvent::dispatchSync($body, $headers)),
            ]),
            default => AsyncPlausibleEvent::dispatch($body, $headers),
        };

        return response('ok', 202, ['Content-Type' => self::EVENT_CONTENT_TYPE]);
    }
}
