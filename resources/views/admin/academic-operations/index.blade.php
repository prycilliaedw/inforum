@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data akademik.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-dashboard.panel title="Mata kuliah per semester" description="Pilih mata kuliah, semester, dan kelas yang membukanya.">
        <form method="POST" action="{{ route('admin.academic-operations.course-offerings.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="course_id">Mata kuliah</label>
                    <select id="course_id" name="course_id" required>
                        <option value="">Pilih mata kuliah</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>{{ $course->code }} | {{ $course->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="academic_period_id">Semester</label>
                    <select id="academic_period_id" name="academic_period_id" required>
                        <option value="">Pilih semester</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected((string) old('academic_period_id') === (string) $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="class_section_id">Kelas, jika ada</label>
                    <select id="class_section_id" name="class_section_id">
                        <option value="">Tanpa kelas tertentu</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" @selected((string) old('class_section_id') === (string) $section->id)>{{ $section->cohort_name }} | {{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="offering_code">Kode mata kuliah semester ini (opsional)</label>
                    <input id="offering_code" name="offering_code" maxlength="50" value="{{ old('offering_code') }}">
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Simpan mata kuliah semester ini</button></div>
        </form>

        @if ($offerings->isEmpty())
            <x-dashboard.empty-state title="Belum ada mata kuliah untuk semester ini" message="Pilih mata kuliah dan semester, lalu simpan untuk menambahkannya ke daftar." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Kode</th><th>Mata kuliah</th><th>Semester</th><th>Kelas</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($offerings as $item)
                            <tr>
                                <td>{{ $item->offering_code ?: '—' }}</td>
                                <td><span class="cell-primary">{{ $item->course_code }}</span><span class="cell-secondary">{{ $item->course_name }}</span></td>
                                <td>{{ $item->period_name }}</td>
                                <td>{{ $item->cohort_name ? $item->cohort_name.' | '.$item->section_name : 'Umum' }}</td>
                                <td><x-dashboard.status-badge :status="$item->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>{{ $offerings->total() }} mata kuliah untuk semester ini</span>{{ $offerings->links() }}</div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Dosen pengampu" description="Pilih dosen dan mata kuliah yang akan diajarkan.">
        <form method="POST" action="{{ route('admin.academic-operations.course-instructors.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="course_instructor_offering">Mata kuliah dan semester</label>
                    <select id="course_instructor_offering" name="course_offering_id" required>
                        <option value="">Pilih mata kuliah</option>
                        @foreach ($offeringOptions as $offering)
                            <option value="{{ $offering->id }}" @selected((string) old('course_offering_id') === (string) $offering->id)>{{ $offering->code }} | {{ $offering->course_name }} | {{ $offering->period_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="lecturer_id">Dosen aktif</label>
                    <select id="lecturer_id" name="lecturer_id" required>
                        <option value="">Pilih dosen</option>
                        @foreach ($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected((string) old('lecturer_id') === (string) $lecturer->id)>{{ $lecturer->name }} | {{ $lecturer->username }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="teaching_period">Waktu mengajar</label>
                    <select id="teaching_period" name="teaching_period" required>
                        @foreach (['full_semester' => 'Satu semester', 'pre_midterm' => 'Sebelum UTS', 'post_midterm' => 'Setelah UTS'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('teaching_period', 'full_semester') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Tambahkan dosen</button></div>
        </form>

        @if ($instructors->isEmpty())
            <x-dashboard.empty-state title="Belum ada dosen pengampu" message="Dosen yang ditambahkan akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Mata kuliah</th><th>Semester</th><th>Dosen</th><th>Waktu mengajar</th></tr></thead>
                    <tbody>
                        @foreach ($instructors as $item)
                            <tr>
                                <td><span class="cell-primary">{{ $item->course_code }}</span><span class="cell-secondary">{{ $item->course_name }}</span></td>
                                <td>{{ $item->period_name }}</td>
                                <td><span class="cell-primary">{{ $item->lecturer_name }}</span><span class="cell-secondary">{{ $item->username }}</span></td>
                                <td>{{ ['full_semester' => 'Satu semester', 'pre_midterm' => 'Sebelum UTS', 'post_midterm' => 'Setelah UTS'][$item->teaching_period] ?? $item->teaching_period }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Total {{ $instructors->total() }} penugasan</span>{{ $instructors->links() }}</div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Ketua tingkat kelas" description="Pilih mahasiswa yang bertugas sebagai Ketua Tingkat (Komti).">
        <form method="POST" action="{{ route('admin.academic-operations.class-committees.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="committee_section">Kelas</label>
                    <select id="committee_section" name="class_section_id" required>
                        <option value="">Pilih kelas</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" @selected((string) old('class_section_id') === (string) $section->id)>{{ $section->cohort_name }} | {{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="committee_period">Semester</label>
                    <select id="committee_period" name="academic_period_id" required>
                        <option value="">Pilih semester</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected((string) old('academic_period_id') === (string) $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="committee_student">Mahasiswa Ketua Tingkat</label>
                    <select id="committee_student" name="student_id" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->name }} | {{ $student->username }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="committee_start">Mulai bertugas (opsional)</label>
                    <input id="committee_start" type="date" name="starts_on" value="{{ old('starts_on') }}">
                </div>
                <div class="field">
                    <label for="committee_end">Selesai bertugas (opsional)</label>
                    <input id="committee_end" type="date" name="ends_on" value="{{ old('ends_on') }}">
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Tetapkan Ketua Tingkat</button></div>
        </form>

        @if ($committees->isEmpty())
            <x-dashboard.empty-state title="Belum ada Ketua Tingkat" message="Tugas Ketua Tingkat yang dibuat akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Angkatan / kelas</th><th>Semester</th><th>Mahasiswa</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($committees as $item)
                            <tr>
                                <td>{{ $item->cohort_name }} | {{ $item->section_name }}</td>
                                <td>{{ $item->period_name }}</td>
                                <td><span class="cell-primary">{{ $item->student_name }}</span><span class="cell-secondary">{{ $item->username }}</span></td>
                                <td><x-dashboard.status-badge :status="$item->is_active ? 'active' : 'inactive'" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Total {{ $committees->total() }} penugasan Ketua Tingkat</span>{{ $committees->links() }}</div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Jadwal praktikum" description="Pilih mata kuliah untuk membuat jadwal praktikum.">
        <form method="POST" action="{{ route('admin.academic-operations.practical-offerings.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="practical_course_offering">Mata kuliah dan semester</label>
                    <select id="practical_course_offering" name="course_offering_id" required>
                        <option value="">Pilih mata kuliah</option>
                        @foreach ($offeringOptions as $offering)
                            <option value="{{ $offering->id }}" @selected((string) old('course_offering_id') === (string) $offering->id)>{{ $offering->code }} | {{ $offering->course_name }} | {{ $offering->period_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="practical_name">Nama praktikum</label>
                    <input id="practical_name" name="name" maxlength="120" value="{{ old('name') }}" required>
                </div>
                <div class="field">
                    <label for="practical_code">Kode (opsional)</label>
                    <input id="practical_code" name="code" maxlength="50" value="{{ old('code') }}">
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Buat praktikum</button></div>
        </form>
        @if ($practicals->isEmpty())
            <x-dashboard.empty-state title="Belum ada jadwal praktikum" message="Jadwal praktikum yang dibuat akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Kode</th><th>Praktikum</th><th>Mata kuliah</th><th>Periode</th></tr></thead>
                    <tbody>
                        @foreach ($practicals as $item)
                            <tr><td>{{ $item->code ?: '—' }}</td><td>{{ $item->name }}</td><td>{{ $item->course_code }} | {{ $item->course_name }}</td><td>{{ $item->period_name }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Total {{ $practicals->total() }} praktikum</span>{{ $practicals->links() }}</div>
        @endif
    </x-dashboard.panel>

            <x-dashboard.panel title="Kelompok praktikum" description="Pilih jadwal praktikum dan kelompok mahasiswa.">
        <form method="POST" action="{{ route('admin.academic-operations.practical-groups.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="group_practical">Penawaran praktikum</label>
                    <select id="group_practical" name="practical_offering_id" required>
                        <option value="">Pilih praktikum</option>
                        @foreach ($practicalOptions as $practical)
                            <option value="{{ $practical->id }}" @selected((string) old('practical_offering_id') === (string) $practical->id)>{{ $practical->course_code }} | {{ $practical->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="practical_group_id">Kelompok</label>
                    <select id="practical_group_id" name="practical_group_id" required>
                        <option value="">Pilih kelompok</option>
                        @foreach ($practicalGroups as $group)
                            <option value="{{ $group->id }}" @selected((string) old('practical_group_id') === (string) $group->id)>{{ $group->cohort_name }} | {{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Tambahkan kelompok</button></div>
        </form>
        @if ($groupAssignments->isEmpty())
            <x-dashboard.empty-state title="Belum ada penugasan kelompok" message="Kelompok praktikum yang ditetapkan akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Mata kuliah</th><th>Praktikum</th><th>Kelompok</th><th>Angkatan</th></tr></thead>
                    <tbody>
                        @foreach ($groupAssignments as $item)
                            <tr><td>{{ $item->course_code }}</td><td>{{ $item->practical_name }}</td><td>{{ $item->group_name }}</td><td>{{ $item->cohort_name }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Total {{ $groupAssignments->total() }} kelompok tertaut</span>{{ $groupAssignments->links() }}</div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Asisten praktikum" description="Pilih mahasiswa yang bertugas sebagai Asisten Dosen (Asdos).">
        <form method="POST" action="{{ route('admin.academic-operations.practical-assistants.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="assistant_practical">Penawaran praktikum</label>
                    <select id="assistant_practical" name="practical_offering_id" required>
                        <option value="">Pilih praktikum</option>
                        @foreach ($practicalOptions as $practical)
                            <option value="{{ $practical->id }}" @selected((string) old('practical_offering_id') === (string) $practical->id)>{{ $practical->course_code }} | {{ $practical->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="assistant_id">Mahasiswa Asisten Dosen</label>
                    <select id="assistant_id" name="assistant_id" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($asdos as $assistant)
                            <option value="{{ $assistant->id }}" @selected((string) old('assistant_id') === (string) $assistant->id)>{{ $assistant->name }} | {{ $assistant->username }} | {{ $assistant->period_name ?? 'Semua periode' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Tetapkan asisten</button></div>
        </form>
        @if ($assistants->isEmpty())
            <x-dashboard.empty-state title="Belum ada asisten praktikum" message="Asisten yang ditetapkan akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Mata kuliah</th><th>Praktikum</th><th>Asisten</th></tr></thead>
                    <tbody>
                        @foreach ($assistants as $item)
                            <tr><td>{{ $item->course_code }}</td><td>{{ $item->practical_name }}</td><td><span class="cell-primary">{{ $item->student_name }}</span><span class="cell-secondary">{{ $item->username }}</span></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Total {{ $assistants->total() }} asisten</span>{{ $assistants->links() }}</div>
        @endif
    </x-dashboard.panel>
@endsection
