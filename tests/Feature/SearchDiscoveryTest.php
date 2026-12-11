<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_is_indexable_and_sitemap_is_valid_xml(): void
    {
        config(['seo.site_url' => 'https://arkonago.de']);
        $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag')->assertSee('ArkonaGo');
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('https://arkonago.de/', (string) $xml->url[0]->loc);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://arkonago.de/sitemap.xml');
        $this->get('/?sendungsnummer=EXAMPLE')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
