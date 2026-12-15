@props(['title', 'description' => null, 'class' => ''])

<section {{ $attributes->merge(['class' => 'panel '.$class]) }}>
    <div class="panel-heading">
        <div>
            <h2>{{ $title }}</h2>
        </div>
        {{ $heading ?? '' }}
    </div>
    <div class="panel-content">{{ $slot }}</div>
</section>
