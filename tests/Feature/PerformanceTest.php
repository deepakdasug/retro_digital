<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_html_respects_compression_negotiation_and_preserves_the_form(): void
    {
        $response = $this->get('/', ['Accept-Encoding' => 'gzip, deflate'])
            ->assertOk()->assertHeader('Content-Encoding', 'gzip');
        $html = gzdecode($response->getContent());
        $this->assertStringContainsString('id="heroVideo"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringNotContainsString('alpinejs@', $html);
        $this->assertLessThan(strlen($html), strlen($response->getContent()));

        $this->get('/', ['Accept-Encoding' => 'gzip;q=0, identity'])
            ->assertOk()->assertHeaderMissing('Content-Encoding')->assertSee('Business Made Easy');
    }

    public function test_dashboard_chart_buckets_and_formatted_content_follow_edits(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1)->startOfDay());
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $contact = Contact::create([
            'name' => 'Reader', 'phone' => '1234567890', 'email' => 'reader@example.com',
            'service' => 'SEO', 'company_name' => '   ',
        ]);
        $contact->created_at = now()->subDay();
        $contact->save();
        $post = BlogPost::create([
            'title' => 'Sample', 'slug' => 'sample', 'excerpt' => 'Summary', 'author_name' => 'Author',
            'is_published' => false, 'content_blocks' => [['type' => 'html', 'content' => '<p>Sample</p>']],
        ]);
        $response = $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('companyEnquiries', 0)->assertViewHas('blogContentCount', 1);
        $chart = $response->viewData('overviewChartData');
        $this->assertSame([0, 0, 0, 0, 0, 1, 0], $chart['7d']['contacts']);
        $this->assertSame([0, 0, 0, 0, 1, 0], $chart['6m']['contacts']);
        $this->assertSame([0, 0, 0, 0, 0, 1], $chart['6m']['blogs']);
        $this->assertCount(30, $chart['30d']['blogs']);
        $this->assertArrayNotHasKey('content_blocks', $response->viewData('blogRecords')->first()->getAttributes());

        $post->update(['content_blocks' => []]);
        $this->assertSame(0, BlogPost::formattedContentCount());
        $post->update(['content_blocks' => [['type' => 'paragraph', 'content' => 'Updated']]]);
        $this->assertSame(1, BlogPost::formattedContentCount());
        $post->delete();
        $this->assertSame(0, BlogPost::formattedContentCount());
    }
}
