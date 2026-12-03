<label class="field">
    <span>{{ $nameLabel }}</span>
    <input name="name" type="text" autocomplete="off" maxlength="120" value="{{ is_string(old('name')) ? old('name') : '' }}" required>
</label>
<label class="field">
    <span>Username</span>
    <input name="username" type="text" autocomplete="off" autocapitalize="none" spellcheck="false"
           minlength="3" maxlength="40" value="{{ is_string(old('username')) ? old('username') : '' }}" required>
    <small>Use letters, numbers, dots, underscores or hyphens.</small>
</label>
@include('shared.password', ['creating' => true])
