@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali isi pengumuman dan penerimanya.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-dashboard.panel title="Buat pengumuman" description="Tulis informasi dan pilih siapa yang akan menerimanya.">
        <form method="POST" action="{{ route('admin.announcements.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="announcement_category_id">Kategori</label>
                    <select id="announcement_category_id" name="announcement_category_id">
                        <option value="">Tanpa kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('announcement_category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="announcement_status">Status</label>
                    <select id="announcement_status" name="status" required>
                        <option value="draft" @selected(old('status', 'draft') === 'draft')>Draf</option>
                        <option value="published" @selected(old('status') === 'published')>Terbit</option>
                    </select>
                </div>
                <div class="field field--full">
                    <label for="announcement_title">Judul</label>
                    <input id="announcement_title" name="title" maxlength="180" value="{{ old('title') }}" required>
                </div>
                <div class="field field--full">
                    <label for="announcement_body">Isi</label>
                    <textarea id="announcement_body" name="body" maxlength="50000" required>{{ old('body') }}</textarea>
                </div>
                <div class="field">
                    <label for="announcement_expires_at">Tanggal dan waktu berakhir (opsional)</label>
                    <input id="announcement_expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
                </div>
                <div class="field">
                    <label for="announcement_target">Penerima pengumuman</label>
                    <select id="announcement_target" name="target" required>
                        <option value="">Pilih penerima</option>
                        @foreach ($targets as $target)
                            <option value="{{ $target['value'] }}" @selected(old('target') === $target['value'])>{{ $target['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Simpan pengumuman</button></div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel title="Daftar pengumuman" description="Atur penerima dan status setiap pengumuman.">
        @if ($announcements->isEmpty())
            <x-dashboard.empty-state title="Belum ada pengumuman" message="Pengumuman yang dibuat akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Judul</th><th>Kategori</th><th>Audiens</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($announcements as $item)
                            <tr>
                                <td><span class="cell-primary">{{ $item->title }}</span>
                                    @if ($item->expires_at)<span class="cell-secondary">Berakhir {{ \Illuminate\Support\Carbon::parse($item->expires_at)->format('d/m/Y H:i') }}</span>@endif
                                </td>
                                <td>{{ $item->category_name ?: '—' }}</td>
                                <td>{{ $item->target_summary }}</td>
                                <td><x-dashboard.status-badge :status="$item->status" /></td>
                                <td>
                                    <form method="POST" action="{{ route('admin.announcements.targets.store', $item->id) }}">
                                        @csrf
                                        <div class="field">
                                            <label for="target-{{ $item->id }}">Tambah penerima</label>
                                            <select id="target-{{ $item->id }}" name="target" required>
                                                <option value="">Pilih penerima</option>
                                                @foreach ($targets as $target)
                                                    <option value="{{ $target['value'] }}">{{ $target['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button class="button button--small" type="submit">Tambah penerima</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.announcements.status', $item->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $item->status === 'published' ? 'draft' : 'published' }}">
                                        <button class="button button--small" type="submit">{{ $item->status === 'published' ? 'Jadikan draf' : 'Terbitkan' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Menampilkan {{ $announcements->firstItem() }}–{{ $announcements->lastItem() }} dari {{ $announcements->total() }}</span>{{ $announcements->links() }}</div>
        @endif
    </x-dashboard.panel>
@endsection
