@extends('layouts.app')
@section('title', 'Log in')

@section('content')
<div class="card" style="max-width:420px;margin:40px auto;">
    <h1>Log in</h1>
    <p class="muted">Demo app — use one of the seeded accounts below (password: <code>password</code>).</p>

    <form method="POST" action="{{ url('/login') }}">
        @csrf
        <p><input type="email" name="email" value="{{ old('email', 'alice@demo.test') }}" placeholder="Email" required style="width:100%"></p>
        <p><input type="password" name="password" value="password" placeholder="Password" required style="width:100%"></p>
        <button class="btn primary" type="submit">Log in</button>
    </form>

    <h2 style="margin-top:20px">Demo accounts</h2>
    <table>
        @foreach ($demoUsers as $u)
            <tr><td>{{ $u->name }}</td><td><code>{{ $u->email }}</code></td></tr>
        @endforeach
    </table>
</div>
@endsection
