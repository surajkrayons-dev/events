<article class="stat-card">
    <div class="metric-heading">
        <span>{{ $label }}</span>
        <span class="metric-icon" aria-hidden="true">{{ $icon }}</span>
    </div>
    <strong>{{ number_format($value) }}</strong>
    <small>{{ $description }}</small>
</article>
