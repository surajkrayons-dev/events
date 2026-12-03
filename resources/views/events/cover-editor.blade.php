<section class="panel spaced cover-editor">
    <h2>Event cover</h2>
    <img class="cover-preview" data-cover-image alt="Event cover" @if ($event->cover_path) src="{{ route('registration.cover', [$company, $event]) }}" @else hidden @endif>
    <form class="form-stack spaced" data-cover-form method="POST" enctype="multipart/form-data" action="{{ route($coverRoute, [$company, $event]) }}">
        @csrf
        <label class="field">
            <span>Cover image</span>
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" aria-describedby="cover-image-guide" required>
            <small id="cover-image-guide">
                <strong>Recommended 1536 × 1024 px (3:2).</strong> Keep faces, logos and text near the center for banner cropping.
                JPEG, PNG or WebP up to 5 MB.
            </small>
        </label>
        <div class="actions">
            <button class="button primary" type="submit">Save cover</button>
            <button class="button secondary" type="submit" name="remove" value="1" formnovalidate @unless ($event->cover_path) hidden @endunless>Remove cover</button>
        </div>
        <p class="muted" data-cover-status role="status" hidden></p>
    </form>
</section>
