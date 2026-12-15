@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    <div class="dashboard-grid">
        @foreach ($catalogs as $catalog)
            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>{{ $catalog['title'] }}</h2>
                        <p>{{ $catalog['description'] }}</p>
                    </div>
                </div>
                <div class="panel-content">
                    <a class="button button--primary" href="{{ route('admin.master-data.index', $catalog['slug']) }}">
                        Kelola daftar ini
                    </a>
                </div>
            </section>
        @endforeach
    </div>
@endsection
