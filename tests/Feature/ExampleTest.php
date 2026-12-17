<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_logos_link_home_and_return_to_the_top_on_the_homepage(): void
    {
        foreach ([route('about') => route('home'), route('home') => '#home'] as $page => $destination) {
            $html = $this->get($page)->assertOk()->getContent();
            $document = new \DOMDocument();
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);

            foreach (['siteHeader', 'mobileNavDrawer', 'siteFooter'] as $id) {
                $link = $xpath->query("//*[@id='$id']//a[img[contains(@src, '/logo.png')]]")->item(0);
                $this->assertNotNull($link, "Missing logo link in $id");
                $this->assertSame($destination, $link->getAttribute('href'));
            }
        }
    }

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Business Made Easy');
        $response->assertSee('with Retrotech');
        $response->assertSee('360° IT and Digital Solutions Company');
        $response->assertSee('Top Six Reasons to Trust Our IT Expertise');
        $response->assertSee('O-126, O-145, O-146 The Shopping Mall');
    }
}
