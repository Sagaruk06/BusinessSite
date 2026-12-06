<section class="auth-card auth-card--login" id="login" aria-labelledby="login-title">
    <div class="auth-card__eyebrow"><span class="auth-status-dot"></span> Your workspace awaits</div>
    <h1 id="login-title">Welcome Back</h1>
    <p class="auth-card__intro">Continue building your digital presence.</p>

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="login-email">Email</label>
            <input
                id="login-email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                placeholder="you@company.com"
                required
                autofocus
                @if ($errors->get('email')) aria-invalid="true" aria-describedby="login-email-error" @endif
            >
            <x-input-error id="login-email-error" :messages="$errors->get('email')" class="auth-field__error" />
        </div>

        <div class="auth-field">
            <label for="login-password">Password</label>
            <div class="auth-password">
                <input
                    id="login-password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    required
                    @if ($errors->get('password')) aria-invalid="true" aria-describedby="login-password-error" @endif
                >
                <button class="auth-password__toggle" type="button" data-password-toggle="login-password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                </button>
            </div>
            <x-input-error id="login-password-error" :messages="$errors->get('password')" class="auth-field__error" />
        </div>

        <div class="auth-form__meta">
            <label class="auth-check" for="remember_me">
                <input id="remember_me" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Remember me</span>
            </label>
            @if (Route::has('password.request'))
                <a class="auth-text-link" href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>

        <button class="auth-button auth-button--primary" type="submit">
            <span>Sign In</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>

    <p class="auth-card__footnote">New to BusinessSite? <a href="{{ route('register') }}">Create Account</a></p>
</section>
