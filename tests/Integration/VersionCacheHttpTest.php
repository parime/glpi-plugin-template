<?php

/**
 * -------------------------------------------------------------------------
 * Mon plugin for GLPI
 * Copyright (C) 2026 Vincent GUILLOTTE
 * https://github.com/parime/glpi-plugin-template
 * -------------------------------------------------------------------------
 * LICENSE
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version. See LICENSE for the full text.
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Monplugin\Tests\Integration;

use GlpiPlugin\Monplugin\Compat\Http;
use GlpiPlugin\Monplugin\PluginVersion;

/**
 * "Plugin version" component with the real GLPI cache (storage and removal on uninstall), and the
 * outgoing HTTP calls through the GLPI core client, against the test GLPI itself (localhost): a
 * status code is returned, never thrown; a network failure throws.
 */
final class VersionCacheHttpTest extends IntegrationTestCase
{
    public function testStateIsStoredInTheGlpiCacheAndRemovedOnUninstall(): void
    {
        global $GLPI_CACHE;

        $calls = 0;
        $fetch = static function () use (&$calls): array {
            $calls++;

            return ['status' => 200, 'headers' => [], 'body' => (string) json_encode([
                'tag_name' => 'v99.0.0',
                'html_url' => 'https://github.com/parime/glpi-plugin-template/releases/tag/v99.0.0',
                'assets'   => [],
            ])];
        };
        PluginVersion::uninstall('monplugin');

        $status = (new PluginVersion('monplugin', 'parime/glpi-plugin-template', '0.1.0', $fetch))->status();
        $this->assertSame(PluginVersion::STATE_UPDATE_AVAILABLE, $status['state']);
        $this->assertIsArray($GLPI_CACHE->get(PluginVersion::cacheKey('monplugin')));

        // Second display within 12 hours: read from the cache, GitHub is not called again.
        (new PluginVersion('monplugin', 'parime/glpi-plugin-template', '0.1.0', $fetch))->status();
        $this->assertSame(1, $calls);

        PluginVersion::uninstall('monplugin');
        $this->assertNull($GLPI_CACHE->get(PluginVersion::cacheKey('monplugin')));
    }

    public function testHttpReturnsStatusCodesAndThrowsOnNetworkFailure(): void
    {
        if (class_exists(\Glpi\Toolbox\HttpClient::class)) {
            $this->markTestSkipped('GLPI 12: the core client refuses localhost (private network) by design.');
        }

        $missing = Http::get('http://localhost/plugins/monplugin/front/does-not-exist.php', [], 5);
        $this->assertSame(404, $missing['status']);
        $this->assertIsString($missing['body']);
        $this->assertIsArray($missing['headers']);

        $this->expectException(\Throwable::class);
        Http::get('http://monplugin-test.invalid/', [], 2);
    }

    public function testUrlRefusedByGlpiAllowlistIsNeverFetched(): void
    {
        if (!method_exists(\Toolbox::class, 'isUrlSafe')) {
            $this->markTestSkipped('GLPI 12: no GLPI_SERVERSIDE_URL_ALLOWLIST, the core HttpClient applies its own policy.');
        }

        // La liste par défaut du cœur refuse un port explicite : refus avant tout accès réseau.
        $url = 'https://allowlist.example.test:8443/version.json';
        $this->assertFalse(Http::isAllowedByGlpi($url));
        $this->assertTrue(Http::isAllowedByGlpi('https://example.test/version.json'));

        try {
            Http::get($url, [], 2);
            $this->fail('An URL refused by GLPI_SERVERSIDE_URL_ALLOWLIST must not be fetched.');
        } catch (\RuntimeException $e) {
            $this->assertSame(Http::ERROR_URL_NOT_ALLOWED, $e->getCode());
        }
    }
}
