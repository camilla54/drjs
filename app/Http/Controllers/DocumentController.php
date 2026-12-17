<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    public function create(): View
    {
        return view('documents.create', ['categories' => Document::categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'file' => ['bail', 'required', 'file', 'max:10240'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'title.max' => 'Limitez le titre à 255 caractères.',
            'category.max' => 'Limitez la catégorie à 100 caractères.',
            'file.max' => 'La taille maximale est de 10 Mo.',
            'file.uploaded' => 'L’importation a échoué. Sélectionnez à nouveau le fichier.',
        ]);

        $file = $request->file('file');
        if (! $file->getSize()) {
            throw ValidationException::withMessages(['file' => 'Le fichier est vide.']);
        }
        $extension = Str::lower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        if (! isset(Document::FORMATS[$extension]) || Document::FORMATS[$extension] !== $mime) {
            throw ValidationException::withMessages(['file' => 'Vérifiez le format et l’extension du fichier.']);
        }

        $name = $file->getClientOriginalName();
        if (mb_strlen($name) > 255 || preg_match('/[[:cntrl:]]/', $name)) {
            throw ValidationException::withMessages(['file' => 'Renommez le fichier avec un nom valide de 255 caractères maximum.']);
        }

        $disk = Storage::disk('local');
        $path = 'documents/'.Str::uuid().'.'.$extension;
        try {
            if (! $disk->putFileAs('documents', $file, basename($path))) {
                throw ValidationException::withMessages(['file' => 'Impossible de stocker le fichier. Réessayez.']);
            }

            Document::create([
                'title' => $data['title'],
                'category' => Str::squish($data['category']),
                'original_name' => $name,
                'path' => $path,
                'mime_type' => $mime,
                'size' => $file->getSize(),
            ]);
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        return to_route('documents.index')->with('notice', 'Document importé.');
    }

    public function preview(Document $document): StreamedResponse
    {
        abort_unless($document->canPreview(), 404);

        return $this->fileResponse($document, 'inline');
    }

    public function download(Document $document): StreamedResponse
    {
        return $this->fileResponse($document, 'attachment');
    }

    private function fileResponse(Document $document, string $disposition): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        return $disk->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }
}
