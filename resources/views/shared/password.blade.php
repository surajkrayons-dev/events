<div class="field">
    <label for="account-password">Password</label>
    <div class="password-control" data-password>
        <input id="account-password" name="password" type="password" autocomplete="{{ ($creating ?? false) ? 'new-password' : 'current-password' }}"
               @if ($creating ?? false) minlength="{{ \App\Support\AccountInput::PASSWORD_MIN }}" maxlength="{{ \App\Support\AccountInput::PASSWORD_MAX }}" aria-describedby="password-length" @endif required>
        <button type="button" data-password-toggle aria-controls="account-password" aria-pressed="false" hidden>Show</button>
    </div>
    @if ($creating ?? false)
        <small id="password-length">Use {{ \App\Support\AccountInput::PASSWORD_MIN }} to {{ \App\Support\AccountInput::PASSWORD_MAX }} characters.</small>
    @endif
</div>
