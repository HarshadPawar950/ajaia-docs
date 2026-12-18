@extends('layouts.app')
@section('title', 'No access')

@section('content')
<div class="card" style="max-width:520px;margin:40px auto;text-align:center">
    <h1>🔒 No access</h1>
    <p>{{ $exception->getMessage() ?: 'You do not have access to this page.' }}</p>
    <p class="muted">Ask the document owner to share it with you.</p>
    <a class="btn primary" href="{{ route('documents.index') }}">Back to my documents</a>
</div>
@endsection
