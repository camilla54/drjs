<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_drjs_branding_on_home_login_and_dashboard(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()->assertSee('drjs-haute-matsiatra.png')->assertSee('bureau-drjs-hm.jpeg')->assertSee('Haute Matsiatra');

        $this->get(route('login'))->assertOk()->assertSee('Connexion')->assertSee('Adresse e-mail')
            ->assertSee('drjs-haute-matsiatra.png')->assertSee('bureau-drjs-hm.jpeg')->assertDontSee('email@example.com');

        $this->actingAs(\App\Models\User::factory()->create())->get(route('dashboard'))
            ->assertOk()->assertSee('drjs-haute-matsiatra.png')->assertSee('bureau-drjs-hm.jpeg')->assertSee('Se déconnecter')
            ->assertDontSee('github.com/laravel')->assertDontSee('laravel.com/docs');
    }
}
