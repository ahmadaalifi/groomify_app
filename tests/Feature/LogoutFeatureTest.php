<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_preserves_active_disc_theme(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();

        $this->actingAs($user)
            ->withSession(['disc_theme' => 'dominance'])
            ->post(route('logout'), [
                'redirect' => '/',
            ])
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSame('dominance', session('disc_theme'));
    }

    public function test_logout_redirects_back_to_the_current_path(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();

        $this->actingAs($user)
            ->withSession(['disc_theme' => 'dominance'])
            ->post(route('logout'), [
                'redirect' => '/history',
            ])
            ->assertRedirect('/history');
    }
}
