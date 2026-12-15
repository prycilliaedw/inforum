@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali jadwal atau reservasi.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="toolbar">
        <p class="text-small">Jadwal yang waktunya bertabrakan tidak dapat disimpan untuk ruangan yang sama.</p>
        <div class="table-actions">
            <a class="button" href="{{ route('admin.schedules.create', 'class') }}">Buat jadwal kelas</a>
            <a class="button button--primary" href="{{ route('admin.schedules.create', 'practical') }}">Buat jadwal praktikum</a>
        </div>
    </div>

    <x-dashboard.panel title="Jadwal kelas" description="Lihat waktu, pengajar, kelas, dan ruangan.">
        @if ($classSchedules->isEmpty())
            <x-dashboard.empty-state title="Belum ada jadwal kelas" message="Pilih Buat jadwal kelas untuk menambahkan jadwal." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Waktu</th><th>Mata kuliah</th><th>Kelas</th><th>Dosen</th><th>Ruangan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($classSchedules as $item)
                            <tr>
                                <td><span class="cell-primary">{{ \Illuminate\Support\Carbon::parse($item->start_at)->format('d/m/Y H:i') }}</span><span class="cell-secondary">s/d {{ \Illuminate\Support\Carbon::parse($item->end_at)->format('H:i') }}</span></td>
                                <td><span class="cell-primary">{{ $item->course_code }}</span><span class="cell-secondary">{{ $item->course_name }}</span></td>
                                <td>{{ $item->group_name }}</td>
                                <td>{{ $item->instructor_name }}</td>
                                <td>{{ $item->room_name ? $item->room_code.' · '.$item->room_name : 'Belum dipesan' }}</td>
                                <td><x-dashboard.status-badge :status="$item->reservation_status ?? $item->status" /></td>
                                <td>
                                    <div class="table-actions">
                                        @if ($item->status === 'scheduled')
                                            <form method="POST" action="{{ route('admin.schedules.reservation', ['type' => 'class', 'occurrence' => $item->id]) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="field">
                                                    <label class="sr-only" for="class-room-{{ $item->id }}">Ruangan sesi</label>
                                                    <select id="class-room-{{ $item->id }}" name="room_id">
                                                        <option value="">Pilih ruangan</option>
                                                        @foreach ($rooms as $room)
                                                            <option value="{{ $room->id }}" @selected((string) $item->room_id === (string) $room->id)>{{ $room->code }} · {{ $room->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <input type="hidden" name="status" value="reserved">
                                                <button class="button button--small" type="submit">Simpan ruangan</button>
                                            </form>
                                            @if ($item->room_id)
                                                <form method="POST" action="{{ route('admin.schedules.reservation', ['type' => 'class', 'occurrence' => $item->id]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="room_id" value="{{ $item->room_id }}">
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button class="button button--small" type="submit">Kosongkan ruangan</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.schedules.cancel', ['type' => 'class', 'occurrence' => $item->id]) }}"
                                                onsubmit="return confirm('Batalkan sesi kelas ini dan lepaskan reservasinya?')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="button button--small" type="submit">Batalkan jadwal</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $classSchedules->firstItem() }}–{{ $classSchedules->lastItem() }} dari {{ $classSchedules->total() }}</span>
                {{ $classSchedules->links() }}
            </div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Jadwal praktikum" description="Lihat waktu, kelompok, asisten, dan ruangan.">
        @if ($practicalSchedules->isEmpty())
            <x-dashboard.empty-state title="Belum ada sesi praktikum" message="Buat jadwal praktikum untuk penawaran yang tersedia." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Waktu</th><th>Praktikum</th><th>Kelompok</th><th>Asisten</th><th>Ruangan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($practicalSchedules as $item)
                            <tr>
                                <td><span class="cell-primary">{{ \Illuminate\Support\Carbon::parse($item->start_at)->format('d/m/Y H:i') }}</span><span class="cell-secondary">s/d {{ \Illuminate\Support\Carbon::parse($item->end_at)->format('H:i') }}</span></td>
                                <td><span class="cell-primary">{{ $item->course_code }}</span><span class="cell-secondary">{{ $item->practical_name }}</span></td>
                                <td>{{ $item->group_name }}</td>
                                <td>{{ $item->instructor_name }}</td>
                                <td>{{ $item->room_name ? $item->room_code.' · '.$item->room_name : 'Belum dipesan' }}</td>
                                <td><x-dashboard.status-badge :status="$item->reservation_status ?? $item->status" /></td>
                                <td>
                                    <div class="table-actions">
                                        @if ($item->status === 'scheduled')
                                            <form method="POST" action="{{ route('admin.schedules.reservation', ['type' => 'practical', 'occurrence' => $item->id]) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="field">
                                                    <label class="sr-only" for="practical-room-{{ $item->id }}">Ruangan sesi</label>
                                                    <select id="practical-room-{{ $item->id }}" name="room_id">
                                                        <option value="">Pilih ruangan</option>
                                                        @foreach ($rooms as $room)
                                                            <option value="{{ $room->id }}" @selected((string) $item->room_id === (string) $room->id)>{{ $room->code }} · {{ $room->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <input type="hidden" name="status" value="reserved">
                                                <button class="button button--small" type="submit">Simpan ruangan</button>
                                            </form>
                                            @if ($item->room_id)
                                                <form method="POST" action="{{ route('admin.schedules.reservation', ['type' => 'practical', 'occurrence' => $item->id]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="room_id" value="{{ $item->room_id }}">
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button class="button button--small" type="submit">Kosongkan ruangan</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.schedules.cancel', ['type' => 'practical', 'occurrence' => $item->id]) }}"
                                                onsubmit="return confirm('Batalkan sesi praktikum ini dan lepaskan reservasinya?')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="button button--small" type="submit">Batalkan jadwal</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $practicalSchedules->firstItem() }}–{{ $practicalSchedules->lastItem() }} dari {{ $practicalSchedules->total() }}</span>
                {{ $practicalSchedules->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
