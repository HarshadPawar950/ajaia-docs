@extends('layouts.app')
@section('title', 'My documents')

@section('content')
<div class="card">
    <div class="row" style="justify-content:space-between">
        <form method="POST" action="{{ route('documents.store') }}">
            @csrf
            <button class="btn primary" type="submit">+ New document</button>
        </form>

        <form method="POST" action="{{ route('documents.import') }}" enctype="multipart/form-data" class="row">
            @csrf
            <label class="muted" for="file">Import a file as a new document <strong>(.txt or .md, max 1 MB)</strong>:</label>
            <input id="file" type="file" name="file" accept=".txt,.md,text/plain,text/markdown" required>
            <button class="btn" type="submit">Upload</button>
        </form>
    </div>
</div>

<div class="card">
    <h2>My documents <span class="badge owner">Owner</span></h2>
    @if ($owned->isEmpty())
        <p class="muted">No documents yet. Create one or import a file.</p>
    @else
        <table>
            <tr><th>Title</th><th>Shared with</th><th>Last edited</th></tr>
            @foreach ($owned as $doc)
                <tr>
                    <td><a href="{{ route('documents.edit', $doc) }}">{{ $doc->title }}</a></td>
                    <td class="muted">{{ $doc->collaborators->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="muted">{{ $doc->updated_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</div>

<div class="card">
    <h2>Shared with me <span class="badge shared">Shared</span></h2>
    @if ($shared->isEmpty())
        <p class="muted">Nothing has been shared with you yet.</p>
    @else
        <table>
            <tr><th>Title</th><th>Owner</th><th>Last edited</th></tr>
            @foreach ($shared as $doc)
                <tr>
                    <td><a href="{{ route('documents.edit', $doc) }}">{{ $doc->title }}</a></td>
                    <td class="muted">{{ $doc->owner->name }}</td>
                    <td class="muted">{{ $doc->updated_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</div>
@endsection
