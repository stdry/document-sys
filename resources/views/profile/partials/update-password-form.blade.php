<section>
    <p class="text-gray-600 mb-8">
        Ensure your account is using a long, random password to stay secure.
    </p>

    <form method="post" action="{{ route('password.update') }}" class="mw-600px">
        @csrf
        @method('put')

        <div class="mb-6">
            <label for="update_password_current_password" class="form-label fw-semibold required">Current Password</label>
            <input id="update_password_current_password" name="current_password" type="password"
                class="form-control form-control-solid @error('current_password', 'updatePassword') is-invalid @enderror"
                autocomplete="current-password" />
            @error('current_password', 'updatePassword')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-6">
            <label for="update_password_password" class="form-label fw-semibold required">New Password</label>
            <input id="update_password_password" name="password" type="password"
                class="form-control form-control-solid @error('password', 'updatePassword') is-invalid @enderror"
                autocomplete="new-password" />
            @error('password', 'updatePassword')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-6">
            <label for="update_password_password_confirmation" class="form-label fw-semibold required">Confirm Password</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                class="form-control form-control-solid @error('password_confirmation', 'updatePassword') is-invalid @enderror"
                autocomplete="new-password" />
            @error('password_confirmation', 'updatePassword')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-primary">Save</button>

            @if (session('status') === 'password-updated')
                <span class="text-success fs-7 fw-semibold">Saved.</span>
            @endif
        </div>
    </form>
</section>
