<?php

namespace App\Support;

/**
 * Neon routes connections by the TLS server name (SNI), which libpq only sends from version 14.
 * PHP on Windows and Vercel's PHP runtime ship an older libpq, so a plain Neon URL fails with
 * "SSL connection has been closed unexpectedly" / "Endpoint ID is not specified".
 * Neon's documented workaround: put the endpoint ID in front of the password
 * ("endpoint=ep-xxx$password"). This does that for Neon URLs and leaves any other URL alone.
 */
class DatabaseUrl
{
    public static function withNeonEndpoint(?string $url): ?string
    {
        if (!$url) {
            return $url;
        }

        $parts = parse_url($url);
        if (!isset($parts['host'], $parts['pass'])
            || !preg_match('/^(ep-[a-z0-9-]+?)(-pooler)?\.[a-z0-9.-]+\.neon\.tech$/i', $parts['host'], $m)) {
            return $url;
        }

        $password = rawurldecode($parts['pass']);
        if (str_starts_with($password, 'endpoint=')) {
            return $url;
        }

        $password = rawurlencode('endpoint=' . $m[1] . '$' . $password);

        return $parts['scheme'] . '://' . $parts['user'] . ':' . $password . '@' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . ($parts['path'] ?? '')
            . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
