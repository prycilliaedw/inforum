<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function catalogs(Request $request, DashboardDataService $dashboard): View
    {
        return view('admin.master-data.catalogs', array_merge(
            $dashboard->pageShell($request->user(), 'Data akademik', 'Pilih daftar data yang ingin Anda perbarui.'),
            ['catalogs' => $this->catalogSummaries()]
        ));
    }

    public function index(string $catalog, Request $request, DashboardDataService $dashboard): View
    {
        $definition = $this->definition($catalog);
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = DB::table($definition['table']);

        if ($search = $validated['q'] ?? null) {
            $query->where(function (Builder $query) use ($definition, $search): void {
                foreach ($definition['search'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        return view('admin.master-data.index', array_merge(
            $dashboard->pageShell($request->user(), $definition['title'], $definition['description']),
            [
                'catalog' => $definition,
                'records' => $query->orderBy($definition['sort'])->paginate(15)->withQueryString(),
            ]
        ));
    }

    public function create(string $catalog, Request $request, DashboardDataService $dashboard): View
    {
        $definition = $this->definition($catalog);

        return view('admin.master-data.form', array_merge(
            $dashboard->pageShell($request->user(), 'Tambah '.$definition['singular'], $definition['description']),
            ['catalog' => $definition, 'record' => null, 'options' => $this->options($definition)]
        ));
    }

    public function store(string $catalog, Request $request): RedirectResponse
    {
        $definition = $this->definition($catalog);
        $data = $request->validate($this->rules($definition, $request));
        $this->validateCrossFieldRules($catalog, $data);

        DB::transaction(function () use ($request, $definition, $data): void {
            DB::table($definition['table'])->insert(array_merge($data, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'created', $definition['slug'], $definition['singular']);
        });

        return redirect()->route('admin.master-data.index', $catalog)->with('status', $definition['singular'].' berhasil dibuat.');
    }

    public function edit(string $catalog, int $record, Request $request, DashboardDataService $dashboard): View
    {
        $definition = $this->definition($catalog);
        $item = DB::table($definition['table'])->where('id', $record)->firstOrFail();

        return view('admin.master-data.form', array_merge(
            $dashboard->pageShell($request->user(), 'Edit '.$definition['singular'], $definition['description']),
            ['catalog' => $definition, 'record' => $item, 'options' => $this->options($definition)]
        ));
    }

    public function update(string $catalog, int $record, Request $request): RedirectResponse
    {
        $definition = $this->definition($catalog);
        $item = DB::table($definition['table'])->where('id', $record)->firstOrFail();
        $data = $request->validate($this->rules($definition, $request, $item));
        $this->validateCrossFieldRules($catalog, $data);

        DB::transaction(function () use ($request, $definition, $item, $data): void {
            DB::table($definition['table'])->where('id', $item->id)->update(array_merge($data, [
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'updated', $definition['slug'], $definition['singular']);
        });

        return redirect()->route('admin.master-data.index', $catalog)->with('status', $definition['singular'].' berhasil diperbarui.');
    }

    public function destroy(string $catalog, int $record, Request $request): RedirectResponse
    {
        $definition = $this->definition($catalog);
        $item = DB::table($definition['table'])->where('id', $record)->firstOrFail();

        DB::transaction(function () use ($request, $definition, $item): void {
            $references = $this->foreignKeyReferences($definition['table'], $item->id);
            if ($references !== []) {
                throw ValidationException::withMessages([
                    'record' => 'Data tidak dapat dihapus karena masih digunakan oleh: '.implode(', ', $references).'.',
                ]);
            }

            DB::table($definition['table'])->where('id', $item->id)->delete();
            $this->logActivity($request->user(), 'deleted', $definition['slug'], $definition['singular']);
        });

        return redirect()->route('admin.master-data.index', $catalog)->with('status', $definition['singular'].' berhasil dihapus.');
    }

    private function definition(string $slug): array
    {
        $catalogs = [
            'assignment-types' => [
                'slug' => 'assignment-types', 'table' => 'assignment_types', 'title' => 'Jenis penugasan',
                'singular' => 'Jenis penugasan', 'description' => 'Atur tugas tambahan, seperti Kaprodi, Kepala Lab, Ketua Tingkat, dan Asisten Dosen.',
                'search' => ['code', 'name'], 'sort' => 'name', 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'description' => 'Deskripsi'],
                'fields' => [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'string', 'max:50'], 'unique' => true],
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    'description' => ['label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
                ],
            ],
            'cohorts' => [
                'slug' => 'cohorts', 'table' => 'cohorts', 'title' => 'Angkatan',
                'singular' => 'Angkatan', 'description' => 'Atur nama dan tahun angkatan mahasiswa.',
                'search' => ['name'], 'sort' => 'year', 'columns' => ['year' => 'Tahun', 'name' => 'Nama', 'is_active' => 'Aktif'],
                'fields' => [
                    'year' => ['label' => 'Tahun angkatan', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1900', 'max:65535'], 'unique' => true],
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
                    'is_active' => ['label' => 'Status', 'type' => 'boolean', 'rules' => ['required', 'boolean']],
                ],
            ],
            'class-sections' => [
                'slug' => 'class-sections', 'table' => 'class_sections', 'title' => 'Kelas',
                'singular' => 'Kelas', 'description' => 'Atur daftar kelas untuk setiap angkatan.',
                'search' => ['name'], 'sort' => 'name', 'columns' => ['cohort_id' => 'ID Angkatan', 'name' => 'Nama kelas'],
                'fields' => [
                    'cohort_id' => ['label' => 'Angkatan', 'type' => 'select', 'source' => 'cohorts', 'rules' => ['required', 'integer', 'exists:cohorts,id']],
                    'name' => ['label' => 'Nama kelas', 'type' => 'text', 'rules' => ['required', 'string', 'max:100'], 'unique_scope' => 'cohort_id'],
                ],
            ],
            'practical-groups' => [
                'slug' => 'practical-groups', 'table' => 'practical_groups', 'title' => 'Kelompok praktikum',
                'singular' => 'Kelompok praktikum', 'description' => 'Atur kelompok praktikum untuk setiap angkatan.',
                'search' => ['name'], 'sort' => 'name', 'columns' => ['cohort_id' => 'ID Angkatan', 'name' => 'Nama kelompok'],
                'fields' => [
                    'cohort_id' => ['label' => 'Angkatan', 'type' => 'select', 'source' => 'cohorts', 'rules' => ['required', 'integer', 'exists:cohorts,id']],
                    'name' => ['label' => 'Nama kelompok', 'type' => 'text', 'rules' => ['required', 'string', 'max:100'], 'unique_scope' => 'cohort_id'],
                ],
            ],
            'courses' => [
                'slug' => 'courses', 'table' => 'courses', 'title' => 'Mata kuliah',
                'singular' => 'Mata kuliah', 'description' => 'Atur nama, kode, dan jumlah SKS mata kuliah.',
                'search' => ['code', 'name'], 'sort' => 'code', 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'credits' => 'SKS', 'is_active' => 'Aktif'],
                'fields' => [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'string', 'max:30'], 'unique' => true],
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    'credits' => ['label' => 'SKS', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:255']],
                    'description' => ['label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
                    'is_active' => ['label' => 'Status', 'type' => 'boolean', 'rules' => ['required', 'boolean']],
                ],
            ],
            'rooms' => [
                'slug' => 'rooms', 'table' => 'rooms', 'title' => 'Ruangan',
                'singular' => 'Ruangan', 'description' => 'Atur nama, jenis, dan kapasitas ruang kelas atau laboratorium.',
                'search' => ['code', 'name'], 'sort' => 'code', 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'room_type' => 'Jenis', 'capacity' => 'Kapasitas', 'is_active' => 'Aktif'],
                'fields' => [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'string', 'max:30'], 'unique' => true],
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    'room_type' => ['label' => 'Jenis ruangan', 'type' => 'text', 'rules' => ['required', 'string', 'max:30']],
                    'capacity' => ['label' => 'Kapasitas', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:65535']],
                    'is_active' => ['label' => 'Status', 'type' => 'boolean', 'rules' => ['required', 'boolean']],
                    'notes' => ['label' => 'Catatan', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
                ],
            ],
            'service-types' => [
                'slug' => 'service-types', 'table' => 'service_types', 'title' => 'Jenis layanan',
                'singular' => 'Jenis layanan', 'description' => 'Atur pilihan layanan yang dapat diajukan mahasiswa.',
                'search' => ['code', 'name'], 'sort' => 'name', 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'is_active' => 'Aktif'],
                'fields' => [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'string', 'max:50'], 'unique' => true],
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    'description' => ['label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
                    'is_active' => ['label' => 'Status', 'type' => 'boolean', 'rules' => ['required', 'boolean']],
                ],
            ],
            'project-types' => [
                'slug' => 'project-types', 'table' => 'project_types', 'title' => 'Jenis proyek',
                'singular' => 'Jenis proyek', 'description' => 'Atur jenis proyek serta jumlah anggota kelompok.',
                'search' => ['code', 'name'], 'sort' => 'name', 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'min_members' => 'Min.', 'max_members' => 'Maks.', 'is_active' => 'Aktif'],
                'fields' => [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'string', 'max:40'], 'unique' => true],
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    'min_members' => ['label' => 'Minimal anggota', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:255']],
                    'max_members' => ['label' => 'Maksimal anggota', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:255']],
                    'is_active' => ['label' => 'Status', 'type' => 'boolean', 'rules' => ['required', 'boolean']],
                ],
            ],
        ];

        abort_unless(isset($catalogs[$slug]), 404);

        return $catalogs[$slug];
    }

    private function catalogSummaries(): array
    {
        return [
            ['slug' => 'assignment-types', 'title' => 'Jenis penugasan', 'description' => 'Kaprodi, Kepala Lab, Ketua Tingkat, dan Asisten Dosen.'],
            ['slug' => 'cohorts', 'title' => 'Angkatan', 'description' => 'Nama, tahun, dan status angkatan.'],
            ['slug' => 'class-sections', 'title' => 'Kelas', 'description' => 'Daftar kelas di setiap angkatan.'],
            ['slug' => 'practical-groups', 'title' => 'Kelompok praktikum', 'description' => 'Daftar kelompok untuk kegiatan praktikum.'],
            ['slug' => 'courses', 'title' => 'Mata kuliah', 'description' => 'Nama mata kuliah, kode, dan jumlah SKS.'],
            ['slug' => 'rooms', 'title' => 'Ruangan', 'description' => 'Ruang kelas dan laboratorium beserta kapasitasnya.'],
            ['slug' => 'service-types', 'title' => 'Jenis layanan', 'description' => 'Pilihan layanan yang dapat diajukan mahasiswa.'],
            ['slug' => 'project-types', 'title' => 'Jenis proyek', 'description' => 'Jenis proyek dan jumlah anggota kelompok.'],
        ];
    }

    private function options(array $definition): array
    {
        $options = [];
        foreach ($definition['fields'] as $name => $field) {
            if (isset($field['source'])) {
                $options[$name] = DB::table($field['source'])->orderBy('name')->get(['id', 'name']);
            }
        }

        return $options;
    }

    private function rules(array $definition, Request $request, ?object $record = null): array
    {
        $rules = [];
        foreach ($definition['fields'] as $name => $field) {
            $fieldRules = $field['rules'];
            if ($field['unique'] ?? false) {
                $fieldRules[] = Rule::unique($definition['table'], $name)->ignore($record?->id);
            } elseif (isset($field['unique_scope'])) {
                $scopeField = $field['unique_scope'];
                $scopeValue = $request->input($scopeField, $record?->{$scopeField});
                $unique = Rule::unique($definition['table'], $name)
                    ->where(fn (Builder $query) => $query->where($scopeField, $scopeValue))
                    ->ignore($record?->id);
                $fieldRules[] = $unique;
            }
            $rules[$name] = $fieldRules;
        }

        return $rules;
    }

    private function validateCrossFieldRules(string $catalog, array $data): void
    {
        if ($catalog === 'project-types' && $data['min_members'] > $data['max_members']) {
            throw ValidationException::withMessages([
                'max_members' => 'Maksimal anggota tidak boleh lebih kecil dari minimal anggota.',
            ]);
        }
    }

    private function foreignKeyReferences(string $parentTable, int $id): array
    {
        $references = [];
        foreach (Schema::getTables() as $tableInfo) {
            $table = $tableInfo['name'] ?? null;
            if (! is_string($table) || $table === $parentTable) {
                continue;
            }

            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if (($foreignKey['foreign_table'] ?? null) !== $parentTable) {
                    continue;
                }

                foreach ($foreignKey['columns'] as $column) {
                    if (DB::table($table)->where($column, $id)->exists()) {
                        $references[] = $table;
                        break;
                    }
                }
            }
        }

        return array_values(array_unique($references));
    }

    private function logActivity(User $user, string $action, string $module, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $user->id,
            'action' => $action,
            'module' => 'master_data.'.$module,
            'description' => ucfirst($action).' '.$description.'.',
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
