<?php

namespace App\Support;

/**
 * Neon routes connections by the TLS server name (SNI), which libpq only sends from version 14.
 * PHP on Windows and Vercel's PHP runtime ship an older libpq, so a plain Neon URL fails with
 * "SSL connection has been closed unexpectedly" / "Endpoint ID is not specified".
 * Neon's documented workaround: put the endpoint ID in front of the password
 * ("endpoint=ep-xxx$password"). This does that for Neon URLs and leaves any other URL alone.
 * It also pins port 5432, which Neon URLs leave out.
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
        if (!str_starts_with($password, 'endpoint=')) {
            $password = 'endpoint=' . $m[1] . '$' . $password;
        }
        $password = rawurlencode($password);

        return $parts['scheme'] . '://' . $parts['user'] . ':' . $password . '@' . $parts['host']
            // Neon URLs carry no port; without one Laravel would take DB_PORT from .env (a local port).
            . ':' . ($parts['port'] ?? 5432)
            . ($parts['path'] ?? '')
            . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
