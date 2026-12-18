<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Support\DocumentImporter;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('documents.index', [
            'owned' => $user->ownedDocuments()->with('collaborators:id,name')->latest('updated_at')->get(),
            'shared' => Document::sharedWith($user)->with('owner:id,name')->latest('updated_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $document = $request->user()->ownedDocuments()->create([
            'title' => 'Untitled document',
            'content' => '',
        ]);

        return redirect()->route('documents.edit', $document);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:1024', 'extensions:'.implode(',', DocumentImporter::SUPPORTED_EXTENSIONS)],
        ], [
            'file.extensions' => 'Only .txt and .md files can be imported.',
            'file.max' => 'Files must be 1 MB or smaller.',
        ]);

        $data = DocumentImporter::fromUpload($request->file('file'));
        $document = $request->user()->ownedDocuments()->create($data);

        return redirect()->route('documents.edit', $document)
            ->with('status', 'Imported "'.$document->title.'" as a new document.');
    }

    public function edit(Request $request, Document $document): View
    {
        $this->authorizeAccess($request, $document);

        $document->load(['owner:id,name,email', 'collaborators:id,name,email']);

        return view('documents.edit', [
            'document' => $document,
            'isOwner' => $document->isOwnedBy($request->user()),
        ]);
    }

    /** Autosave / manual save endpoint used by the editor (JSON). */
    public function update(Request $request, Document $document): JsonResponse
    {
        $this->authorizeAccess($request, $document);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['nullable', 'string', 'max:500000'],
        ]);

        $document->update([
            'title' => trim($data['title']),
            'content' => HtmlSanitizer::clean($data['content'] ?? ''),
        ]);

        return response()->json([
            'saved_at' => $document->updated_at->toIso8601String(),
            'title' => $document->title,
        ]);
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->isOwnedBy($request->user()), 403, 'Only the owner can delete this document.');

        $document->delete();

        return redirect()->route('documents.index')->with('status', 'Document deleted.');
    }

    private function authorizeAccess(Request $request, Document $document): void
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403, 'You do not have access to this document.');
    }
}
