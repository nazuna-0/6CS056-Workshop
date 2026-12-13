<x-layouts.app title="Login">
    <h1>Login</h1>

    @if ($errors->any())
        <div class="alert alert-error">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form-input name="email" label="Email" type="email" />
        <x-form-input name="password" label="Password" type="password" />

        <button type="submit" class="btn">Login</button>
        <a href="{{ route('register') }}">No account? Register</a>
    </form>
</x-layouts.app>