<?php

namespace Tests\Unit;

use App\Support\DatabaseUrl;
use Illuminate\Support\ConfigurationUrlParser;
use PHPUnit\Framework\TestCase;

class DatabaseUrlTest extends TestCase
{
    public function test_neon_url_gets_the_endpoint_in_the_password(): void
    {
        $url = DatabaseUrl::withNeonEndpoint('postgresql://neondb_owner:p%40ss;w0rd@ep-cool-darkness-a1b2c3-pooler.us-east-1.aws.neon.tech/neondb?sslmode=require&channel_binding=require', '11.4');
        $config = (new ConfigurationUrlParser)->parseConfiguration(['url' => $url]);

        $this->assertSame('endpoint=ep-cool-darkness-a1b2c3$p@ss;w0rd', $config['password']);
        $this->assertSame('neondb_owner', $config['username']);
        $this->assertSame('ep-cool-darkness-a1b2c3-pooler.us-east-1.aws.neon.tech', $config['host']);
        $this->assertSame('neondb', $config['database']);
        $this->assertSame('require', $config['sslmode']);
        $this->assertSame(5432, $config['port'], 'No port in a Neon URL must not fall back to DB_PORT from .env.');
    }

    public function test_direct_host_and_already_prefixed_or_other_urls_are_left_alone(): void
    {
        $this->assertStringContainsString('endpoint%3Dep-abc-123%24secret',
            DatabaseUrl::withNeonEndpoint('postgresql://u:secret@ep-abc-123.eu-central-1.aws.neon.tech/db', '11.4'));

        $prefixed = 'postgresql://u:endpoint%3Dep-abc-123%24secret@ep-abc-123.eu-central-1.aws.neon.tech:5432/db';
        $this->assertSame($prefixed, DatabaseUrl::withNeonEndpoint($prefixed));

        $other = 'postgres://u:secret@db.example.com:5432/app?sslmode=require';
        $this->assertSame($other, DatabaseUrl::withNeonEndpoint($other));
        $this->assertNull(DatabaseUrl::withNeonEndpoint(null));
    }

    public function test_newer_libpq_sends_sni_so_the_password_is_left_alone(): void
    {
        $url = DatabaseUrl::withNeonEndpoint('postgresql://u:npg_secret@ep-abc-123.c-15.us-east-1.aws.neon.tech/db?sslmode=require', '16.4');
        $config = (new ConfigurationUrlParser)->parseConfiguration(['url' => $url]);

        $this->assertSame('npg_secret', $config['password']);
        $this->assertSame(5432, $config['port']);
    }
}
