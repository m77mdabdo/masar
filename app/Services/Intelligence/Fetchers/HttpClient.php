<?php

declare(strict_types=1);

namespace App\Services\Intelligence\Fetchers;

use App\Models\Source;
use App\Support\PublicHttpUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * The only place this system talks to a publisher.
 *
 * Everything polite lives here so no fetcher can forget it: a User-Agent that
 * names us and gives someone a contact, conditional GET so a feed that has not
 * changed costs both sides nothing, and 429 / Retry-After honoured as an
 * instruction rather than an error.
 */
final class HttpClient
{
    public function __construct(private readonly RobotsPolicy $robots) {}

    /**
     * @return array{response: Response|null, error: string|null, retryAfter: int|null}
     */
    public function get(Source $source, string $url): array
    {
        $agent = (string) config('masar.intelligence.user_agent');

        // Asked before the request, not after. A refusal here is not a failure
        // of the source — it is the publisher's answer, and the only correct
        // response is not to send the request at all.
        if (! $this->robots->allows($url, $agent)) {
            return [
                'response' => null,
                'error' => 'robots.txt disallows this URL (or robots.txt was unreachable)',
                'retryAfter' => null,
            ];
        }

        $headers = ['User-Agent' => $agent];

        // Conditional GET. Most polls should end here, with a 304.
        if (filled($source->etag)) {
            $headers['If-None-Match'] = $source->etag;
        }

        if (filled($source->last_modified)) {
            $headers['If-Modified-Since'] = $source->last_modified;
        }

        // The address is editor-supplied and this runs in the web process when
        // someone presses "check now", so it is checked before the request and
        // again on every hop: a public host that redirects to 127.0.0.1 is the
        // whole trick.
        if (($reason = PublicHttpUrl::rejects($url)) !== null) {
            return ['response' => null, 'error' => 'blocked: '.$reason, 'retryAfter' => null];
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout((int) config('masar.intelligence.timeout_seconds', 15))
                ->withOptions(['allow_redirects' => [
                    'max' => 3,
                    'protocols' => ['http', 'https'],
                    'on_redirect' => function ($request, $response, $uri): void {
                        if (($reason = PublicHttpUrl::rejects((string) $uri)) !== null) {
                            throw new RuntimeException('redirect blocked: '.$reason);
                        }
                    },
                ]])
                ->get($url);
        } catch (ConnectionException $e) {
            return ['response' => null, 'error' => 'connection: '.$e->getMessage(), 'retryAfter' => null];
        } catch (Throwable $e) {
            return ['response' => null, 'error' => 'blocked: '.$e->getMessage(), 'retryAfter' => null];
        }

        if ($response->status() === 429 || $response->status() === 503) {
            // An instruction, not a failure of ours. Honoured exactly.
            $retryAfter = $response->header('Retry-After');

            return [
                'response' => $response,
                'error' => 'rate limited ('.$response->status().')',
                'retryAfter' => is_numeric($retryAfter) ? (int) $retryAfter : null,
            ];
        }

        if ($response->failed()) {
            return ['response' => $response, 'error' => 'http '.$response->status(), 'retryAfter' => null];
        }

        return ['response' => $response, 'error' => null, 'retryAfter' => null];
    }
}
