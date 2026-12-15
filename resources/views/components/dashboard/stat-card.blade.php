@props(['label', 'value', 'description', 'symbol'])

<article class="stat-card">
    <div class="stat-card-top">
        <span class="stat-label">{{ $label }}</span>
    </div>
    <strong class="stat-value">{{ number_format($value) }}</strong>
</article>
