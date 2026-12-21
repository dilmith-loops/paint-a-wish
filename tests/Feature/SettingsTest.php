<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function wish(): Wish
    {
        return Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'm', 'shade' => 'X122']);
    }

    public function test_admin_sets_the_public_wish_count_and_new_wishes_add_to_it(): void
    {
        $this->wish();
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Number to show now');
        $this->actingAs($admin)->put('/admin/settings', ['wish_count' => 1250])->assertRedirect('/admin/settings');

        $this->getJson('/api/tree')->assertJsonPath('count', 1250);
        $this->wish();
        $this->getJson('/api/tree')->assertJsonPath('count', 1251);

        // back to the real number
        $this->actingAs($admin)->put('/admin/settings', ['wish_count' => 2]);
        $this->getJson('/api/tree')->assertJsonPath('count', 2);
    }

    public function test_settings_need_login_and_a_valid_number(): void
    {
        $this->get('/admin/settings')->assertRedirect('/admin/login');
        $this->put('/admin/settings', ['wish_count' => 99])->assertRedirect('/admin/login');
        $this->getJson('/api/tree')->assertJsonPath('count', 0);

        $admin = User::factory()->create();
        $this->actingAs($admin)->put('/admin/settings', ['wish_count' => -5])->assertSessionHasErrors('wish_count');
        $this->actingAs($admin)->put('/admin/settings', ['wish_count' => 'abc'])->assertSessionHasErrors('wish_count');
    }
}
