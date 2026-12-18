@extends('layouts.app')
@section('title', $document->title)

@push('head')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <style>
        .title-input { font-size:1.4rem; font-weight:600; border:1px solid transparent !important; width:100%; padding:6px 8px !important; }
        .title-input:hover, .title-input:focus { border-color: var(--line) !important; }
        #editor { font-size: 1rem; background:#fff; }
        /* Make the whole page area clickable/typeable, not just the existing lines. */
        #editor .ql-editor { min-height: 420px; cursor: text; }
        .ql-toolbar.ql-snow { border-radius: 8px 8px 0 0; background:#fafbfc; }
        .ql-container.ql-snow { border-radius: 0 0 8px 8px; }
        .save-state { font-size:.85rem; min-width: 120px; text-align:right; }
        .save-state.error { color: var(--danger); }
        .layout { display:grid; grid-template-columns: 1fr 260px; gap:18px; }
        @media (max-width: 800px) { .layout { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
<div class="row" style="justify-content:space-between;margin-bottom:12px">
    <a class="btn" href="{{ route('documents.index') }}">← All documents</a>
    <div class="row">
        <span id="save-state" class="save-state muted" aria-live="polite">All changes saved</span>
        <button id="save-btn" class="btn primary" type="button">Save</button>
    </div>
</div>

<div class="layout">
    <div>
        <input id="title" class="title-input" type="text" maxlength="200" value="{{ $document->title }}" aria-label="Document title">
        <div style="height:8px"></div>
        <div id="editor"></div>
    </div>

    <aside>
        <div class="card">
            <h2>Access</h2>
            <p class="muted" style="margin:0 0 10px">
                Owner: <strong>{{ $document->owner->name }}</strong>
                @if ($isOwner) <span class="badge owner">You</span> @else <span class="badge shared">Shared with you</span> @endif
            </p>

            @if ($document->collaborators->isEmpty())
                <p class="muted">Not shared with anyone.</p>
            @else
                <ul style="padding-left:18px;margin:0 0 10px">
                    @foreach ($document->collaborators as $c)
                        <li class="row" style="justify-content:space-between">
                            <span>{{ $c->name }} <span class="muted">(can edit)</span></span>
                            @if ($isOwner)
                                <form method="POST" action="{{ route('shares.destroy', [$document, $c]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn danger" type="submit" title="Remove access">✕</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($isOwner)
                <form method="POST" action="{{ route('shares.store', $document) }}">
                    @csrf
                    <label class="muted" for="share-email">Share with (email)</label>
                    <div class="row" style="margin-top:6px">
                        <input id="share-email" type="email" name="email" placeholder="bob@demo.test" required style="flex:1;min-width:0">
                        <button class="btn" type="submit">Share</button>
                    </div>
                </form>
            @else
                <p class="muted">Only the owner can change sharing.</p>
            @endif
        </div>

        @if ($isOwner)
            <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Delete this document permanently?')">
                @csrf @method('DELETE')
                <button class="btn danger" type="submit">Delete document</button>
            </form>
        @endif
    </aside>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(() => {
    const updateUrl = @json(route('documents.update', $document));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const titleEl = document.getElementById('title');
    const stateEl = document.getElementById('save-state');
    const saveBtn = document.getElementById('save-btn');

    const quill = new Quill('#editor', {
        theme: 'snow',
        placeholder: 'Start writing…',
        modules: {
            toolbar: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['clean'],
            ],
        },
    });

    // Content is sanitised server-side before it is stored.
    const initialHtml = @json($document->content ?? '');
    quill.setContents(quill.clipboard.convert({ html: initialHtml }), 'silent');

    let dirty = false, saving = false, timer = null;

    const setState = (text, isError = false) => {
        stateEl.textContent = text;
        stateEl.classList.toggle('error', isError);
    };

    async function save() {
        if (saving) { schedule(); return; }
        const title = titleEl.value.trim();
        if (!title) { setState('Title cannot be empty', true); return; }

        saving = true; dirty = false; saveBtn.disabled = true;
        setState('Saving…');
        try {
            const res = await fetch(updateUrl, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ title, content: quill.root.innerHTML }),
            });
            if (!res.ok) {
                const body = await res.json().catch(() => ({}));
                throw new Error(body.message || ('Save failed (' + res.status + ')'));
            }
            const data = await res.json();
            document.title = data.title + ' · Ajaia Docs';
            setState('Saved ' + new Date(data.saved_at).toLocaleTimeString());
        } catch (err) {
            dirty = true;
            setState(err.message + ' — retrying', true);
            schedule(4000);
        } finally {
            saving = false; saveBtn.disabled = false;
        }
    }

    function schedule(delay = 1200) {
        dirty = true;
        setState('Unsaved changes…');
        clearTimeout(timer);
        timer = setTimeout(save, delay);
    }

    quill.on('text-change', (_d, _o, source) => { if (source === 'user') schedule(); });
    titleEl.addEventListener('input', () => schedule());
    saveBtn.addEventListener('click', () => { clearTimeout(timer); save(); });
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); clearTimeout(timer); save(); }
    });
    window.addEventListener('beforeunload', (e) => { if (dirty || saving) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
@endpush
