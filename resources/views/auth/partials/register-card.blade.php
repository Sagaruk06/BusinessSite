<section class="auth-card auth-card--signup" aria-labelledby="register-title">
    <div class="auth-card__eyebrow"><span class="auth-status-dot auth-status-dot--violet"></span> A better first impression starts here</div>
    <h1 id="register-title">Start Your Business Journey</h1>
    <p class="auth-card__intro">Create an account and bring your business online.</p>

    <form class="auth-form" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="auth-field">
            <label for="register-name">Full Name</label>
            <input
                id="register-name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                autocomplete="name"
                placeholder="Your name"
                required
                autofocus
                @if ($errors->get('name')) aria-invalid="true" aria-describedby="register-name-error" @endif
            >
            <x-input-error id="register-name-error" :messages="$errors->get('name')" class="auth-field__error" />
        </div>

        <div class="auth-field">
            <label for="register-email">Email</label>
            <input
                id="register-email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                placeholder="you@company.com"
                required
                @if ($errors->get('email')) aria-invalid="true" aria-describedby="register-email-error" @endif
            >
            <x-input-error id="register-email-error" :messages="$errors->get('email')" class="auth-field__error" />
        </div>

        <div class="auth-field">
            <label for="register-password">Password</label>
            <div class="auth-password">
                <input
                    id="register-password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    placeholder="Create a password"
                    required
                    @if ($errors->get('password')) aria-invalid="true" aria-describedby="register-password-error" @endif
                >
                <button class="auth-password__toggle" type="button" data-password-toggle="register-password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                </button>
            </div>
            <x-input-error id="register-password-error" :messages="$errors->get('password')" class="auth-field__error" />
        </div>

        <div class="auth-field">
            <label for="register-password-confirmation">Confirm Password</label>
            <div class="auth-password">
                <input
                    id="register-password-confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Enter your password again"
                    required
                    @if ($errors->get('password_confirmation')) aria-invalid="true" aria-describedby="register-password-confirmation-error" @endif
                >
                <button class="auth-password__toggle" type="button" data-password-toggle="register-password-confirmation" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                </button>
            </div>
            <x-input-error id="register-password-confirmation-error" :messages="$errors->get('password_confirmation')" class="auth-field__error" />
        </div>

        <button class="auth-button auth-button--primary auth-button--signup" type="submit">
            <span>Create Account</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>

    <p class="auth-card__footnote">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</section>
