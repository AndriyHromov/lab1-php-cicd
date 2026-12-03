<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature-тести сесійної автентифікації Blade-інтерфейсу та InvoicePolicy:
 * редирект гостя, 403 для чужого запису, доступ власника, приховування кнопок.
 */
class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_are_available_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Вхід у систему')
            ->assertSee('name="email"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Реєстрація користувача')
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_guest_is_redirected_to_login_from_protected_write_routes(): void
    {
        $invoice = Invoice::factory()->create();

        $this->get(route('ui.invoices.create'))->assertRedirect('/login');
        $this->get(route('ui.invoices.edit', $invoice->id))->assertRedirect('/login');
        $this->post(route('ui.invoices.store'), [])->assertRedirect('/login');
        $this->delete(route('ui.invoices.destroy', $invoice->id))->assertRedirect('/login');
    }

    public function test_guest_sees_no_edit_or_delete_buttons(): void
    {
        Invoice::factory()->create();

        $this->get(route('ui.invoices.index'))
            ->assertOk()
            ->assertDontSee('Редаг.')
            ->assertDontSee('Видалити');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('ui.invoices.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_credentials_shows_error(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $this->post('/register', [
            'name' => 'Новий споживач',
            'email' => 'registered@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('ui.invoices.index'));

        $this->assertDatabaseHas('users', ['email' => 'registered@example.com']);
        $this->assertAuthenticated();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_owner_can_open_edit_form_for_own_invoice(): void
    {
        $owner = User::factory()->create();
        $invoice = Invoice::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('ui.invoices.edit', $invoice->id))
            ->assertOk()
            ->assertSee('name="_method"', false);
    }

    public function test_user_gets_forbidden_on_foreign_invoice_edit_url(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $invoice = Invoice::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->get(route('ui.invoices.edit', $invoice->id))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('ui.invoices.destroy', $invoice->id))
            ->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_owner_sees_edit_and_delete_buttons(): void
    {
        $owner = User::factory()->create();
        Invoice::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('ui.invoices.index'))
            ->assertOk()
            ->assertSee('Редаг.')
            ->assertSee('Видалити');
    }
}
