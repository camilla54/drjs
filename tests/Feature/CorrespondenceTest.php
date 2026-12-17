<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Correspondence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CorrespondenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrative_agents_can_open_the_register(): void
    {
        $this->get(route('mail.index'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::AdministrativeAgent) {
                $this->get(route('dashboard'))->assertSee(route('mail.index'));
                $this->get(route('mail.index'))->assertOk()->assertSee('Nouveau courrier');
            } else {
                $this->get(route('mail.index'))->assertForbidden();
                Livewire::test('pages::correspondence')->assertForbidden();
            }
        }
    }

    public function test_incoming_and_outgoing_mail_can_be_tracked_and_filtered(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::AdministrativeAgent]));
        $page = Livewire::test('pages::correspondence')->call('openForm')
            ->assertSee('Expéditeur')->assertSet('form.status', 'received')
            ->set('form.reference', ' drjs-2026-01 ')->set('form.mail_date', '2026-01-02')
            ->set('form.subject', 'Demande de salle')->set('form.correspondent', 'Club A')
            ->set('form.department', 'Sports')->call('save')->assertHasNoErrors()
            ->assertSee('DRJS-2026-01')->assertSee('02/01/2026');
        $mail = Correspondence::sole();
        $page->call('openForm', $mail->id, true)->assertSet('readOnly', true)
            ->assertSet('form.correspondent', 'Club A')->set('readOnly', false)
            ->set('form.status', 'processed')->set('form.notes', 'Réponse transmise')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('processed', $mail->refresh()->status);
        $this->assertSame('Réponse transmise', $mail->notes);

        $page->call('openForm')->set('form.reference', 'drjs-2026-01')
            ->set('form.subject', 'Réponse officielle')->set('form.correspondent', 'Club B')
            ->call('save')->assertHasErrors('form.reference')
            ->set('form.direction', 'outgoing')->assertSet('form.status', 'sent')
            ->assertSee('Destinataire')->assertSee('Date d’envoi')
            ->set('form.status', 'received')->call('save')->assertHasErrors('form.status')
            ->set('form.status', 'sent')->call('save')->assertHasNoErrors()
            ->set('direction', 'outgoing')->assertSee('Réponse officielle')->assertDontSee('Demande de salle')
            ->set('status', 'returned')->assertDontSee('Réponse officielle')
            ->set('direction', 'incoming')->assertSet('status', '')->assertSee('Demande de salle')
            ->call('clearFilters')->set('search', 'Sports')->assertSee('Demande de salle')->assertDontSee('Réponse officielle')
            ->set('search', 'Club B')->assertSee('Réponse officielle')->assertDontSee('Demande de salle');
        $this->assertDatabaseCount('correspondences', 2);
    }

    public function test_invalid_and_stale_changes_do_not_overwrite_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::AdministrativeAgent]));
        $page = Livewire::test('pages::correspondence')->call('openForm')
            ->set('form.mail_date', '2099-01-01')->call('save')
            ->assertHasErrors(['form.reference', 'form.subject', 'form.correspondent', 'form.mail_date']);
        $mail = Correspondence::create([
            'direction' => 'incoming', 'reference' => 'A-1', 'subject' => 'Invitation',
            'correspondent' => 'Club', 'mail_date' => '2025-06-03', 'status' => 'received',
        ]);
        $page->call('openForm', $mail->id);
        $mail->update(['status' => 'processed']);
        $page->set('form.status', 'processing')->call('save')->assertHasErrors('conflict');
        $this->assertSame('processed', $mail->refresh()->status);
    }
}
