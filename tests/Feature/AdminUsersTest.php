<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_need_login(): void
    {
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->post('/admin/users', ['name' => 'X', 'email' => 'x@example.com', 'password_mode' => 'generate'])->assertRedirect('/admin/login');
        $this->assertSame(0, User::count());
    }

    public function test_add_admin_with_generated_password_that_works_once_shown(): void
    {
        $me = User::factory()->create(['name' => 'Madara']);
        $this->actingAs($me)->get('/admin/users')->assertOk()->assertSee('Madara')->assertSee('You');

        $res = $this->actingAs($me)->post('/admin/users', ['name' => 'Nimal', 'email' => 'Nimal@Example.com', 'password_mode' => 'generate']);
        $res->assertRedirect('/admin/users')->assertSessionHas('new_password');
        $shown = session('new_password');
        $this->assertSame('nimal@example.com', $shown['who']);
        $this->assertSame(20, strlen($shown['password']));

        $nimal = User::where('email', 'nimal@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($shown['password'], $nimal->password));
        $this->actingAs($me)->get('/admin/users')->assertSee('Nimal');
    }

    public function test_typed_passwords_must_be_strong_and_emails_unique(): void
    {
        $me = User::factory()->create(['email' => 'me@example.com']);
        $this->actingAs($me)->post('/admin/users', ['name' => 'A', 'email' => 'a@example.com', 'password_mode' => 'type', 'password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertSessionHasErrors('password');
        $this->actingAs($me)->post('/admin/users', ['name' => 'A', 'email' => 'me@example.com', 'password_mode' => 'generate'])
            ->assertSessionHasErrors('email');

        $this->actingAs($me)->post('/admin/users', ['name' => 'A', 'email' => 'a@example.com', 'password_mode' => 'type', 'password' => 'christmas2026tree', 'password_confirmation' => 'christmas2026tree'])
            ->assertRedirect('/admin/users')->assertSessionMissing('new_password.password');
        $this->assertTrue(Hash::check('christmas2026tree', User::where('email', 'a@example.com')->value('password')));
    }

    public function test_reset_another_admins_password_and_sign_them_out(): void
    {
        config(['session.driver' => 'database']);
        $me = User::factory()->create();
        $other = User::factory()->create(['name' => 'Kamal']);
        DB::table('sessions')->insert(['id' => 'kamal-phone', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($me)->put("/admin/users/{$other->id}", ['name' => 'Kamal P', 'email' => $other->email, 'password_mode' => 'generate'])
            ->assertRedirect('/admin/users')->assertSessionHas('new_password');

        $other->refresh();
        $this->assertSame('Kamal P', $other->name);
        $this->assertTrue(Hash::check(session('new_password')['password'], $other->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $other->id)->count());
    }

    public function test_editing_without_password_keeps_it(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create(['password' => 'old-password-123']);
        $this->actingAs($me)->put("/admin/users/{$other->id}", ['name' => 'New name', 'email' => 'new@example.com', 'password_mode' => 'keep'])
            ->assertRedirect('/admin/users');
        $other->refresh();
        $this->assertSame('new@example.com', $other->email);
        $this->assertTrue(Hash::check('old-password-123', $other->password));
    }

    public function test_changing_your_own_password_needs_the_current_one(): void
    {
        $me = User::factory()->create(['password' => 'current-pass-123']);
        $data = ['name' => $me->name, 'email' => $me->email, 'password_mode' => 'type', 'password' => 'brand-new-pass-456', 'password_confirmation' => 'brand-new-pass-456'];

        $this->actingAs($me)->put("/admin/users/{$me->id}", $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('current-pass-123', $me->fresh()->password));

        $this->actingAs($me)->put("/admin/users/{$me->id}", $data + ['current_password' => 'current-pass-123'])->assertRedirect('/admin/users');
        $this->assertTrue(Hash::check('brand-new-pass-456', $me->fresh()->password));
        $this->assertTrue(Auth::check());
    }

    public function test_remove_admin_but_never_yourself_or_the_last_one(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me)->delete("/admin/users/{$me->id}")->assertSessionHasErrors('user');

        $other = User::factory()->create();
        $this->actingAs($me)->delete("/admin/users/{$other->id}")->assertRedirect('/admin/users');
        $this->assertModelMissing($other);
        $this->assertSame(1, User::count());
    }

    public function test_password_fields_include_show_hide_toggle(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('pw-toggle', false)
            ->assertSee('Show password', false);

        $me = User::factory()->create();
        $this->actingAs($me)->get('/admin/users/create')
            ->assertOk()
            ->assertSee('pw-toggle', false)
            ->assertSee('Show password', false);

        $this->actingAs($me)->get("/admin/users/{$me->id}/edit")
            ->assertOk()
            ->assertSee('pw-toggle', false)
            ->assertSee('Show password', false);
    }
}
