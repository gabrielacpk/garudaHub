<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_rate_winner_once_and_comment_is_escaped(): void
    {
        $this->seed();
        $owner = User::where('email', 'siti@example.com')->firstOrFail();

        $this->actingAs($owner)->post('/projects/3/rating', [
            'nilai' => 4, 'komentar' => '<script>alert(1)</script>',
        ])->assertRedirect('/projects/3');

        $this->actingAs($owner)->post('/projects/3/rating', ['nilai' => 1]);
        $this->assertDatabaseCount('ratings', 1);

        $this->get('/projects/3')
            ->assertSee('4.0 / 5')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_rating_is_rejected_for_others_open_project_and_bad_value(): void
    {
        $this->seed();
        $other = User::where('email', 'budi@example.com')->firstOrFail();

        $this->actingAs($other)->post('/projects/3/rating', ['nilai' => 5])->assertForbidden();
        $this->actingAs($other)->post('/projects/1/rating', ['nilai' => 5]);
        $this->actingAs($other)->post('/projects/7/rating', ['nilai' => 9])->assertSessionHasErrors('nilai');
        $this->assertSame('terbuka', Project::findOrFail(1)->status);
        $this->assertDatabaseCount('ratings', 0);
    }
}
