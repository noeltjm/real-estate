<?php

namespace App\Analytics\Http\Middleware;

use App\Analytics\Jobs\RecordPageVisitJob;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordPageVisit
{
    /** Path prefixes that are never counted as page hits. */
    private const IGNORED = ['up', 'build', 'storage', 'favicon.ico', 'robots.txt', 'admin/analytics'];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /** Log the visit after the response is sent to the client. */
    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() >= 400) {
            return;
        }

        $path = ltrim($request->path(), '/');
        foreach (self::IGNORED as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return;
            }
        }

        try {
            $route = $request->route();
            $propertyId = $route && $route->getName() === 'properties.show'
                ? (int) $route->parameter('property')
                : null;

            RecordPageVisitJob::dispatch([
                'path' => $request->path(),
                'property_id' => $propertyId ?: null,
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
            ]);
        } catch (Throwable) {
            // Analytics must never break a page render.
        }
    }
}
