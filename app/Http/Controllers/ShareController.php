<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Owner-only sharing. Collaborators get edit access (single role, by design).
 */
class ShareController extends Controller
{
    public function store(Request $request, Document $document): RedirectResponse
    {
        $this->authorizeOwner($request, $document);

        $data = $request->validate(['email' => ['required', 'email']]);
        $recipient = User::where('email', strtolower(trim($data['email'])))->first();

        if (! $recipient) {
            return back()->withErrors(['email' => 'No user with that email. Try one of the demo accounts.']);
        }

        if ($recipient->is($request->user())) {
            return back()->withErrors(['email' => 'You already own this document.']);
        }

        $document->collaborators()->syncWithoutDetaching([$recipient->id]);

        return back()->with('status', 'Shared with '.$recipient->name.'.');
    }

    public function destroy(Request $request, Document $document, User $user): RedirectResponse
    {
        $this->authorizeOwner($request, $document);

        $document->collaborators()->detach($user->id);

        return back()->with('status', 'Removed access for '.$user->name.'.');
    }

    private function authorizeOwner(Request $request, Document $document): void
    {
        abort_unless($document->isOwnedBy($request->user()), 403, 'Only the owner can manage sharing.');
    }
}
