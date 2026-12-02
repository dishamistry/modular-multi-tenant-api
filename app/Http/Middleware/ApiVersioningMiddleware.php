<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Enums\ApiVersionStatus;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds version lifecycle headers to API responses and rejects requests to
 * versions that have passed their sunset date (RFC 8594).
 */
final class ApiVersioningMiddleware
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $version = $this->resolveVersion($request);

        if ($version === null) {
            return $next($request);
        }

        $sunset = $this->sunsetDate($version);
        $status = $this->status($sunset);

        if ($status === ApiVersionStatus::Sunset) {
            abort(Response::HTTP_GONE, "API version {$version} has been retired.", [
                'X-Api-Version' => $version,
                'X-Api-Version-Status' => $status->value,
            ]);
        }

        $response = $next($request);

        $response->headers->set('X-Api-Version', $version);
        $response->headers->set('X-Api-Version-Status', $status->value);

        if ($sunset instanceof CarbonInterface) {
            $response->headers->set('Sunset', $sunset->toRfc7231String());
        }

        return $response;
    }

    /**
     * Read the version from the URL, e.g. "api/v1/accounts" gives "v1".
     * Returns null when the segment is not a version configured in config/api.php.
     */
    private function resolveVersion(Request $request): ?string
    {
        $version = Str::lower((string) $request->segment(2));

        return array_key_exists($version, Config::array('api.versions')) ? $version : null;
    }

    private function sunsetDate(string $version): ?CarbonInterface
    {
        $sunset = Config::get("api.versions.{$version}");

        return is_string($sunset) ? Date::parse($sunset)->endOfDay() : null;
    }

    private function status(?CarbonInterface $sunset): ApiVersionStatus
    {
        if (! $sunset instanceof CarbonInterface) {
            return ApiVersionStatus::Active;
        }

        if ($sunset->isPast()) {
            return ApiVersionStatus::Sunset;
        }

        $noticeStartsAt = $sunset->copy()->subDays(Config::integer('api.deprecation.notice.days', 30));

        return $noticeStartsAt->isPast() ? ApiVersionStatus::Deprecated : ApiVersionStatus::Active;
    }
}
