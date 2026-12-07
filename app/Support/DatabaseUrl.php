<?php

namespace App\Support;

/**
 * Neon routes connections by the TLS server name (SNI), which libpq only sends from version 14.
 * PHP on Windows and Vercel's PHP runtime ship an older libpq, so a plain Neon URL fails with
 * "SSL connection has been closed unexpectedly" / "Endpoint ID is not specified".
 * Neon's documented workaround: put the endpoint ID in front of the password
 * ("endpoint=ep-xxx$password"). This does that for Neon URLs when libpq is older than 14, and
 * leaves any other URL alone. A newer libpq (e.g. on GitHub Actions) sends SNI, and Neon then
 * rejects the prefixed password, so there the password is left as it is.
 * It also pins port 5432, which Neon URLs leave out.
 */
class DatabaseUrl
{
    /** @param string|null $libpqVersion defaults to the libpq PHP was built with */
    public static function withNeonEndpoint(?string $url, ?string $libpqVersion = null): ?string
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
        $libpqVersion ??= defined('PGSQL_LIBPQ_VERSION') ? PGSQL_LIBPQ_VERSION : null;
        $sendsSni = $libpqVersion !== null && version_compare($libpqVersion, '14', '>=');
        if (!$sendsSni && !str_starts_with($password, 'endpoint=')) {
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
