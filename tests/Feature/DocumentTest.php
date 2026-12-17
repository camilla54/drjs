<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function uploadPdf(): Document
    {
        $this->actingAs(User::factory()->create(['role' => Role::AdministrativeAgent]));
        $this->post(route('documents.store'), [
            'title' => 'Note régionale',
            'category' => 'Notes de service',
            'file' => UploadedFile::fake()->createWithContent('note.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertSessionHasNoErrors()->assertRedirect(route('documents.index'));

        return Document::sole();
    }

    public function test_agent_can_import_reclassify_archive_read_and_restore(): void
    {
        $document = $this->uploadPdf();
        Storage::disk('local')->assertExists($document->path);
        $this->get(route('documents.create'))->assertOk()->assertSee('Notes de service');
        $this->get(route('documents.index'))->assertOk()->assertSee('Note régionale');
        $page = Livewire::test('pages::documents')
            ->set('search', 'introuvable')->assertDontSee('note.pdf')
            ->set('search', 'note.pdf')->assertSee('Note régionale')
            ->call('edit', $document->id)->set('classification', 'Décisions')
            ->set('title', 'Décision régionale')->call('save')->assertHasNoErrors()
            ->set('category', 'Notes de service')->assertDontSee('note.pdf')
            ->set('category', 'Décisions')->assertSee('Décision régionale')
            ->call('setArchived', $document->id, true)->assertDontSee('note.pdf')
            ->set('scope', 'archived')->assertSee('note.pdf')->assertSee('Restaurer');

        $this->assertNotNull($document->refresh()->archived_at);
        $this->get(route('documents.preview', $document))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=note.pdf')
            ->assertStreamedContent("%PDF-1.4\n%%EOF");
        $this->get(route('documents.download', $document))->assertDownload('note.pdf')
            ->assertStreamedContent("%PDF-1.4\n%%EOF");
        $page->call('setArchived', $document->id, false)->set('scope', 'active')->assertSee('note.pdf');
        $this->assertNull($document->refresh()->archived_at);
    }

    public function test_other_roles_cannot_read_files_or_manage_the_register(): void
    {
        $document = $this->uploadPdf();
        auth()->logout();
        $this->get(route('documents.download', $document))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            if ($role === Role::AdministrativeAgent) {
                continue;
            }
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('documents.index'))->assertForbidden();
            $this->post(route('documents.store'))->assertForbidden();
            $this->get(route('documents.preview', $document))->assertForbidden();
            $this->get(route('documents.download', $document))->assertForbidden();
            Livewire::test('pages::documents')->assertForbidden();
        }
    }

    public function test_invalid_imports_leave_no_files_or_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::AdministrativeAgent]));
        $text = UploadedFile::fake()->createWithContent('note.txt', 'Simple texte');
        foreach ([
            new UploadedFile($text->getPathname(), 'note.pdf', 'application/pdf', null, true),
            UploadedFile::fake()->create('grand.pdf', 10241, 'application/pdf'),
            UploadedFile::fake()->create('vide.pdf', 0, 'application/pdf'),
        ] as $file) {
            $this->post(route('documents.store'), ['title' => 'Note', 'category' => 'Notes', 'file' => $file])
                ->assertSessionHasErrors('file');
        }
        $this->assertDatabaseCount('documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_office_documents_are_downloaded_and_missing_files_return_404(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::AdministrativeAgent]));
        $this->post(route('documents.store'), [
            'title' => 'Compte rendu', 'category' => 'Réunions',
            'file' => UploadedFile::fake()->create('rapport.docx', 20, Document::FORMATS['docx']),
        ])->assertSessionHasNoErrors();
        $document = Document::sole();
        $this->get(route('documents.preview', $document))->assertNotFound();
        $this->get(route('documents.download', $document))->assertDownload('rapport.docx');
        Storage::disk('local')->delete($document->path);
        $this->get(route('documents.download', $document))->assertNotFound();
    }
}
