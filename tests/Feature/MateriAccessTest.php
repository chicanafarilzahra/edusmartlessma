<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MateriAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_materi(): void
    {
        $this->get('/materi')->assertRedirect('/login');
    }

    public function test_siswa_can_access_materi(): void
    {
        $user = User::factory()->create([
            'role' => 'siswa',
        ]);

        $this->actingAs($user)
            ->get('/materi')
            ->assertStatus(200);
    }

    public function test_non_siswa_redirected_to_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->get('/materi')
            ->assertRedirect('/dashboard');
    }

    public function test_siswa_materi_redirects_to_materi(): void
    {
        $user = User::factory()->create([
            'role' => 'siswa',
        ]);

        $this->actingAs($user)
            ->get('/siswa/materi')
            ->assertRedirect('/materi');
    }
}
