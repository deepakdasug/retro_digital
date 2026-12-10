<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTestimonialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_only_shows_admin_added_testimonials_and_moves_them_from_four_onward(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="testimonials"', false);

        foreach (range(1, 2) as $number) {
            Testimonial::create([
                'name' => "Customer {$number}",
                'rating' => 5,
                'content' => "Review {$number}",
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="testimonials"', false);

        Testimonial::create([
            'name' => 'Customer 3',
            'rating' => 5,
            'content' => 'Review 3',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="testimonials"', false)
            ->assertSee('testi-marquee-track is-static')
            ->assertDontSee('testi-controls-bar')
            ->assertDontSee("getElementById('testiStage')", false)
            ->assertDontSee("track.classList.add('is-animated')", false);

        Testimonial::create([
            'name' => 'Customer 4',
            'rating' => 5,
            'content' => 'Review 4',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('testi-marquee-track is-static')
            ->assertSee('testi-controls-bar')
            ->assertSee("getElementById('testiStage')", false)
            ->assertSee("track.classList.add('is-animated')", false);
    }
}
