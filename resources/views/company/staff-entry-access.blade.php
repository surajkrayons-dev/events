<label class="staff-access-option">
    <input type="hidden" name="entry_only" value="0">
    <input type="checkbox" name="entry_only" value="1" @checked(old('entry_only', $member?->isEntryOnly() ?? false))>
    <span><strong>Entry only</strong><small>Scan passes for assigned events. Hide event management, attendee lists and issued passes.</small></span>
</label>
