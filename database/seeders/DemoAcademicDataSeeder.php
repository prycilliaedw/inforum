<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoAcademicDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->normalizeExistingSampleRecords();
            $roles = Role::query()->pluck('id', 'name');
            foreach (['super_admin', 'admin', 'lecturer', 'student'] as $requiredRole) {
                if (! $roles->has($requiredRole)) {
                    throw new RuntimeException("Required role [{$requiredRole}] is missing; demo data was not created.");
                }
            }

            $users = $this->users($roles->all());
            $period = $this->period();
            $master = $this->masterData();
            $records = $this->academicRecords($users, $period, $master);
            $offerings = $this->teachingData($users, $period, $master, $records);
            $project = $this->projectData($users, $period, $master);
            $schedule = $this->scheduleData($users, $period, $master, $offerings);
            $exam = $this->examData($users, $project, $master);
            $queue = $this->supervisionData($users, $period, $master, $project);

            $this->communicationData($users, $project, $master, $queue['validation']);
            $this->serviceData($users, $master);
            $this->reservationData($users['adminprodi'], $master['room'], $schedule, $exam);
        });
    }

    private function normalizeExistingSampleRecords(): void
    {
        foreach ([
            ['academic_periods', 'name', 'Demo 2026/2027 Ganjil', '2026/2027 Ganjil'],
            ['courses', 'code', 'IN-DEMO-101', 'IF-101'],
            ['courses', 'code', 'IN-DEMO-201', 'IF-201'],
            ['project_types', 'code', 'demo_group_project', 'group_project'],
            ['service_types', 'code', 'demo_academic_letter', 'student_academic_letter'],
            ['rooms', 'code', 'DEMO-ROOM-101', 'A-101'],
            ['course_offerings', 'offering_code', 'DEMO-101-A', 'IF-101-A'],
            ['course_offerings', 'offering_code', 'DEMO-201-B', 'IF-201-B'],
            ['practical_offerings', 'code', 'DEMO-PRACT-201', 'IF-201-PR'],
            ['practical_offerings', 'name', 'Praktikum Basis Data Demo', 'Praktikum Basis Data'],
            ['project_assignments', 'title', 'INFORUM Demo Academic Portal', 'Sistem Informasi Akademik Informatika'],
            ['queue_sessions', 'title', 'Antrean Bimbingan INFORUM Demo', 'Antrean Bimbingan Proyek Akhir'],
            ['announcements', 'title', 'Demo: Informasi bimbingan kelompok', 'Informasi jadwal bimbingan kelompok'],
            ['notifications', 'title', 'Demo: Bimbingan kelompok', 'Jadwal bimbingan kelompok'],
            ['service_requests', 'reference_number', 'DEMO-SR-0001', 'LAY-2026-0001'],
        ] as [$table, $column, $old, $new]) {
            DB::table($table)->where($column, $old)->update([$column => $new, 'updated_at' => now()]);
        }

        foreach ([
            ['courses', 'code', 'IF-101', 'description', 'Dasar pengembangan aplikasi web.'],
            ['courses', 'code', 'IF-201', 'description', 'Konsep dan praktik pengelolaan basis data.'],
            ['project_types', 'code', 'group_project', 'name', 'Proyek Kelompok'],
            ['service_types', 'code', 'student_academic_letter', 'name', 'Surat Keterangan Akademik'],
            ['service_types', 'code', 'student_academic_letter', 'description', 'Permintaan surat keterangan akademik.'],
            ['rooms', 'code', 'A-101', 'name', 'Ruang Kuliah A-101'],
            ['rooms', 'code', 'A-101', 'notes', 'Ruang kuliah Program Studi Informatika.'],
            ['exam_schedules', 'notes', 'Jadwal ujian demonstrasi; pemeriksaan dokumen dilakukan offline.', 'notes', 'Seminar proposal proyek akhir.'],
            ['queue_sessions', 'title', 'Antrean Bimbingan Proyek Akhir', 'description', 'Satu nomor antrean untuk setiap kelompok proyek.'],
            ['service_requests', 'reference_number', 'LAY-2026-0001', 'purpose', 'Permohonan surat keterangan aktif kuliah.'],
            ['class_schedule_occurrences', 'notes', 'Sesi kelas demonstrasi.', 'notes', 'Perkuliahan Pemrograman Web.'],
            ['practical_schedule_occurrences', 'notes', 'Sesi praktikum demonstrasi.', 'notes', 'Praktikum Basis Data.'],
            ['queue_status_histories', 'notes', 'Pendaftaran antrean demo.', 'notes', 'Pendaftaran antrean oleh ketua kelompok.'],
            ['supervision_validations', 'notes', 'Validasi demonstrasi menunggu respons perwakilan.', 'notes', 'Catatan bimbingan menunggu tanggapan perwakilan kelompok.'],
            ['supervision_student_responses', 'notes', 'Respons oleh perwakilan kelompok demo.', 'notes', 'Tanggapan dikirim oleh perwakilan kelompok.'],
            ['announcements', 'title', 'Informasi jadwal bimbingan kelompok', 'body', 'Silakan periksa jadwal bimbingan kelompok pada menu Bimbingan.'],
            ['room_reservations', 'notes', 'Reservasi demonstrasi.', 'notes', 'Pemesanan ruang untuk kegiatan akademik.'],
        ] as [$table, $identityColumn, $identity, $column, $value]) {
            DB::table($table)->where($identityColumn, $identity)->update([$column => $value, 'updated_at' => now()]);
        }

        $oldCategoryId = DB::table('announcement_categories')->where('name', 'Demo Akademik')->value('id');
        $academicCategoryId = DB::table('announcement_categories')->where('name', 'Akademik')->value('id');
        if ($oldCategoryId && $academicCategoryId) {
            DB::table('announcements')->where('announcement_category_id', $oldCategoryId)
                ->update(['announcement_category_id' => $academicCategoryId, 'updated_at' => now()]);
            DB::table('announcement_categories')->where('id', $oldCategoryId)->delete();
        } elseif ($oldCategoryId) {
            DB::table('announcement_categories')->where('id', $oldCategoryId)
                ->update(['name' => 'Akademik', 'updated_at' => now()]);
        }

        $this->normalizeSampleAccounts();
    }

    private function normalizeSampleAccounts(): void
    {
        $accounts = $this->sampleAccounts();
        $accounts['superadmin'] = [
            'username' => 'STF-0001',
            'name' => 'Fajar Nugraha Pratama',
            'email' => 'fajar.pratama@example.test',
            'role' => 'super_admin',
            'password' => '14021985',
        ];

        foreach ($accounts as $oldUsername => $account) {
            $user = DB::table('users')->where('username', $oldUsername)->first();
            $target = DB::table('users')->where('username', $account['username'])->first();

            if ($user === null && $oldUsername !== $account['username']) {
                $user = $target;
            }

            if ($user === null) {
                continue;
            }

            if ($target !== null && (int) $target->id !== (int) $user->id) {
                throw new RuntimeException("Login ID [{$account['username']}] is already assigned to another account.");
            }

            DB::table('users')->where('id', $user->id)->update([
                'username' => $account['username'],
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make($account['password']),
                'must_change_password' => true,
                'updated_at' => now(),
            ]);
        }
    }

    private function sampleAccounts(): array
    {
        return [
            'adminprodi' => [
                'username' => 'STF-0002',
                'name' => 'Rina Puspita Sari',
                'email' => 'rina.sari@example.test',
                'role' => 'admin',
                'password' => '22081986',
            ],
            'dosen.kaprodi' => [
                'username' => '0023048301',
                'name' => 'Ahmad Rizky Pratama',
                'email' => 'ahmad.pratama@example.test',
                'role' => 'lecturer',
                'password' => '03051980',
            ],
            'dosen.lab' => [
                'username' => '0015108004',
                'name' => 'Siti Maharani Putri',
                'email' => 'siti.putri@example.test',
                'role' => 'lecturer',
                'password' => '17111983',
            ],
            'mahasiswa.komti' => [
                'username' => 'G1A026001',
                'name' => 'Nadia Putri Anindya',
                'email' => 'nadia.anindya@example.test',
                'role' => 'student',
                'password' => '12032006',
            ],
            'mahasiswa.asdos' => [
                'username' => 'G1A026014',
                'name' => 'Rafi Aditya Saputra',
                'email' => 'rafi.saputra@example.test',
                'role' => 'student',
                'password' => '27072006',
            ],
            'mahasiswa.reguler' => [
                'username' => 'G1A026027',
                'name' => 'Dimas Arya Pratama',
                'email' => 'dimas.pratama@example.test',
                'role' => 'student',
                'password' => '09092006',
            ],
        ];
    }

    private function users(array $roleIds): array
    {
        $users = [];
        foreach ($this->sampleAccounts() as $key => $account) {
            $user = User::query()->firstOrCreate(
                ['username' => $account['username']],
                [
                    'role_id' => $roleIds[$account['role']],
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => Hash::make($account['password']),
                    'must_change_password' => true,
                    'is_active' => true,
                ]
            );

            if ((int) $user->role_id !== (int) $roleIds[$account['role']]) {
                throw new RuntimeException("Login ID [{$account['username']}] already exists with a different role; no account was changed.");
            }

            $user->fill([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make($account['password']),
                'must_change_password' => true,
                'is_active' => true,
            ])->save();

            $users[$key] = $user;
        }

        return $users;
    }

    private function period(): object
    {
        $start = now()->startOfWeek()->toDateString();

        return $this->firstOrCreate('academic_periods', ['name' => '2026/2027 Ganjil'], [
            'starts_on' => $start,
            'ends_on' => now()->startOfWeek()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);
    }

    private function masterData(): array
    {
        $assignmentTypes = [];
        foreach ([
            'kaprodi' => 'Kepala Program Studi',
            'kepala_lab' => 'Kepala Laboratorium',
            'komti' => 'Komisaris Tingkat',
            'asdos' => 'Asisten Dosen',
        ] as $code => $name) {
            $assignmentTypes[$code] = $this->firstOrCreate('assignment_types', ['code' => $code], ['name' => $name]);
        }

        $cohort = $this->firstOrCreate('cohorts', ['year' => 2026], [
            'name' => 'Angkatan 2026',
            'is_active' => true,
        ]);
        $sections = [
            'A' => $this->firstOrCreate('class_sections', ['cohort_id' => $cohort->id, 'name' => 'A']),
            'B' => $this->firstOrCreate('class_sections', ['cohort_id' => $cohort->id, 'name' => 'B']),
        ];
        $groups = [
            'A' => $this->firstOrCreate('practical_groups', ['cohort_id' => $cohort->id, 'name' => 'A']),
            'B' => $this->firstOrCreate('practical_groups', ['cohort_id' => $cohort->id, 'name' => 'B']),
        ];

        $courses = [
            'IF-101' => $this->firstOrCreate('courses', ['code' => 'IF-101'], [
                'name' => 'Pemrograman Web',
                'credits' => 3,
                'description' => 'Dasar pengembangan aplikasi web.',
                'is_active' => true,
            ]),
            'IF-201' => $this->firstOrCreate('courses', ['code' => 'IF-201'], [
                'name' => 'Basis Data',
                'credits' => 3,
                'description' => 'Konsep dan praktik pengelolaan basis data.',
                'is_active' => true,
            ]),
        ];

        $projectType = $this->firstOrCreate('project_types', ['code' => 'group_project'], [
            'name' => 'Proyek Kelompok',
            'min_members' => 3,
            'max_members' => 5,
            'is_active' => true,
        ]);
        $serviceType = $this->firstOrCreate('service_types', ['code' => 'student_academic_letter'], [
            'name' => 'Surat Keterangan Akademik',
            'description' => 'Permintaan surat keterangan akademik.',
            'is_active' => true,
        ]);
        $category = $this->firstOrCreate('announcement_categories', ['name' => 'Akademik'], [
            'color' => 'teal',
        ]);
        $room = $this->firstOrCreate('rooms', ['code' => 'A-101'], [
            'name' => 'Ruang Kuliah A-101',
            'room_type' => 'classroom',
            'capacity' => 40,
            'is_active' => true,
            'notes' => 'Ruang kuliah Program Studi Informatika.',
        ]);

        return compact('assignmentTypes', 'cohort', 'sections', 'groups', 'courses', 'projectType', 'serviceType', 'category', 'room');
    }

    private function academicRecords(array $users, object $period, array $master): array
    {
        $placements = [
            'mahasiswa.komti' => ['A', 'A'],
            'mahasiswa.asdos' => ['B', 'B'],
            'mahasiswa.reguler' => ['A', 'A'],
        ];
        $records = [];

        foreach ($placements as $username => [$section, $group]) {
            $records[$username] = $this->firstOrCreate('student_academic_records', [
                'student_id' => $users[$username]->id,
                'academic_period_id' => $period->id,
            ], [
                'cohort_id' => $master['cohort']->id,
                'class_section_id' => $master['sections'][$section]->id,
                'practical_group_id' => $master['groups'][$group]->id,
                'semester' => 1,
                'status' => 'active',
            ]);
        }

        foreach ([
            'dosen.kaprodi' => 'kaprodi',
            'dosen.lab' => 'kepala_lab',
            'mahasiswa.komti' => 'komti',
            'mahasiswa.asdos' => 'asdos',
        ] as $username => $assignmentCode) {
            $this->firstOrCreate('user_assignments', [
                'user_id' => $users[$username]->id,
                'assignment_type_id' => $master['assignmentTypes'][$assignmentCode]->id,
                'academic_period_id' => $period->id,
            ], [
                'is_active' => true,
                'starts_on' => $period->starts_on,
                'ends_on' => $period->ends_on,
            ]);
        }

        $this->firstOrCreate('class_committees', [
            'class_section_id' => $master['sections']['A']->id,
            'academic_period_id' => $period->id,
            'student_id' => $users['mahasiswa.komti']->id,
        ], ['is_active' => true]);

        return $records;
    }

    private function teachingData(array $users, object $period, array $master, array $records): array
    {
        $offerings = [];
        foreach ([
            ['IF-101', 'A', 'dosen.kaprodi', 'IF-101-A'],
            ['IF-201', 'B', 'dosen.lab', 'IF-201-B'],
        ] as [$courseCode, $section, $lecturer, $offeringCode]) {
            $course = $master['courses'][$courseCode];
            $offering = $this->firstOrCreate('course_offerings', [
                'course_id' => $course->id,
                'academic_period_id' => $period->id,
                'class_section_id' => $master['sections'][$section]->id,
            ], ['offering_code' => $offeringCode, 'status' => 'active']);
            $instructor = $this->firstOrCreate('course_instructors', [
                'course_offering_id' => $offering->id,
                'lecturer_id' => $users[$lecturer]->id,
                'teaching_period' => 'full_semester',
            ]);
            $offerings[$section] = compact('offering', 'instructor');
        }

        $practical = $this->firstOrCreate('practical_offerings', [
            'course_offering_id' => $offerings['B']['offering']->id,
            'name' => 'Praktikum Basis Data',
        ], ['code' => 'IF-201-PR']);
        $groupAssignment = $this->firstOrCreate('practical_group_assignments', [
            'practical_offering_id' => $practical->id,
            'practical_group_id' => $master['groups']['B']->id,
        ]);
        $assistant = $this->firstOrCreate('practical_assistants', [
            'practical_offering_id' => $practical->id,
            'assistant_id' => $users['mahasiswa.asdos']->id,
        ]);

        return compact('offerings', 'practical', 'groupAssignment', 'assistant');
    }

    private function projectData(array $users, object $period, array $master): object
    {
        $project = $this->firstOrCreate('project_assignments', [
            'project_type_id' => $master['projectType']->id,
            'academic_period_id' => $period->id,
            'title' => 'Sistem Informasi Akademik Informatika',
        ], ['project_mode' => 'group', 'status' => 'active']);

        foreach ([
            'mahasiswa.komti' => 'leader',
            'mahasiswa.asdos' => 'member',
            'mahasiswa.reguler' => 'member',
        ] as $username => $memberRole) {
            $this->firstOrCreate('project_assignment_members', [
                'project_assignment_id' => $project->id,
                'student_id' => $users[$username]->id,
            ], ['member_role' => $memberRole]);
        }

        $this->firstOrCreate('project_supervisors', [
            'project_assignment_id' => $project->id,
            'lecturer_id' => $users['dosen.kaprodi']->id,
        ], ['supervisor_order' => 1]);

        return $project;
    }

    private function scheduleData(array $users, object $period, array $master, array $offerings): array
    {
        $periodStart = Carbon::parse($period->starts_on);
        $courseOfferings = $offerings['offerings'];
        $classSeries = $this->firstOrCreate('class_schedule_series', [
            'course_offering_id' => $courseOfferings['A']['offering']->id,
            'course_instructor_id' => $courseOfferings['A']['instructor']->id,
            'class_committee_id' => $this->rowId('class_committees', [
                'class_section_id' => $master['sections']['A']->id,
                'academic_period_id' => $period->id,
                'student_id' => $users['mahasiswa.komti']->id,
            ]),
            'created_by' => $users['adminprodi']->id,
            'session_type' => 'regular',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ], [
            'days_of_week' => json_encode(['monday']),
            'valid_from' => $period->starts_on,
            'valid_until' => $period->ends_on,
            'recurrence_type' => 'weekly',
            'is_active' => true,
        ]);
        $classStart = $periodStart->copy()->addDay()->setTime(9, 0);
        $classOccurrence = $this->firstOrCreate('class_schedule_occurrences', [
            'class_schedule_series_id' => $classSeries->id,
            'start_at' => $classStart->toDateTimeString(),
            'end_at' => $classStart->copy()->addHours(2)->toDateTimeString(),
        ], ['status' => 'scheduled', 'notes' => 'Perkuliahan Pemrograman Web.']);

        $practicalSeries = $this->firstOrCreate('practical_schedule_series', [
            'practical_offering_id' => $offerings['practical']->id,
            'practical_group_assignment_id' => $offerings['groupAssignment']->id,
            'practical_assistant_id' => $offerings['assistant']->id,
            'created_by' => $users['adminprodi']->id,
            'session_type' => 'regular',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ], [
            'days_of_week' => json_encode(['tuesday']),
            'valid_from' => $period->starts_on,
            'valid_until' => $period->ends_on,
            'recurrence_type' => 'weekly',
            'is_active' => true,
        ]);
        $practicalStart = $periodStart->copy()->addDays(2)->setTime(13, 0);
        $practicalOccurrence = $this->firstOrCreate('practical_schedule_occurrences', [
            'practical_schedule_series_id' => $practicalSeries->id,
            'start_at' => $practicalStart->toDateTimeString(),
            'end_at' => $practicalStart->copy()->addHours(2)->toDateTimeString(),
        ], ['status' => 'scheduled', 'notes' => 'Praktikum Basis Data.']);

        return compact('classOccurrence', 'practicalOccurrence');
    }

    private function examData(array $users, object $project, array $master): object
    {
        $registration = $this->firstOrCreate('exam_registrations', [
            'project_assignment_id' => $project->id,
            'exam_type' => 'proposal_seminar',
        ], ['documents_status' => 'pending']);
        $startsAt = Carbon::parse($project->created_at ?? now())->addDays(14)->setTime(10, 0);
        $schedule = $this->firstOrCreate('exam_schedules', [
            'exam_registration_id' => $registration->id,
            'start_at' => $startsAt->toDateTimeString(),
            'end_at' => $startsAt->copy()->addHours(2)->toDateTimeString(),
        ], [
            'status' => 'scheduled',
            'created_by' => $users['adminprodi']->id,
            'notes' => 'Seminar proposal proyek akhir.',
        ]);

        foreach (['mahasiswa.komti', 'mahasiswa.asdos', 'mahasiswa.reguler'] as $username) {
            $this->firstOrCreate('exam_participants', [
                'exam_schedule_id' => $schedule->id,
                'user_id' => $users[$username]->id,
            ], ['participant_role' => 'student']);
        }

        return $schedule;
    }

    private function supervisionData(array $users, object $period, array $master, object $project): array
    {
        $projectType = $master['projectType'];
        $opensAt = Carbon::parse($period->starts_on)->subDay();
        $session = $this->firstOrCreate('queue_sessions', [
            'lecturer_id' => $users['dosen.kaprodi']->id,
            'project_type_id' => $projectType->id,
            'title' => 'Antrean Bimbingan Proyek Akhir',
        ], [
            'description' => 'Satu nomor antrean untuk setiap kelompok proyek.',
            'registration_opens_at' => $opensAt->toDateTimeString(),
            'registration_closes_at' => $opensAt->copy()->addDays(3)->toDateTimeString(),
            'starts_at' => $opensAt->copy()->addDays(4)->toDateTimeString(),
            'status' => 'open',
            'created_by' => $users['dosen.kaprodi']->id,
        ]);
        $request = $this->firstOrCreate('queue_requests', [
            'queue_session_id' => $session->id,
            'project_assignment_id' => $project->id,
        ], [
            'request_type' => 'project_group',
            'student_id' => $users['mahasiswa.komti']->id,
            'status' => 'registered',
            'notes' => 'Didaftarkan oleh perwakilan kelompok.',
        ]);
        $allocation = $this->firstOrCreate('queue_allocations', [
            'queue_request_id' => $request->id,
        ], [
            'queue_session_id' => $session->id,
            'queue_number' => 1,
            'priority_score' => null,
            'estimated_service_at' => $session->starts_at,
            'assigned_by' => $users['dosen.kaprodi']->id,
        ]);

        $this->firstOrCreate('queue_status_histories', [
            'queue_request_id' => $request->id,
            'new_status' => 'registered',
        ], [
            'changed_by' => $users['mahasiswa.komti']->id,
            'old_status' => null,
            'notes' => 'Pendaftaran antrean oleh ketua kelompok.',
        ]);

        $supervisedAt = Carbon::parse($period->starts_on)->addDays(4)->setTime(10, 30);
        $record = $this->firstOrCreate('supervision_records', [
            'project_assignment_id' => $project->id,
            'queue_request_id' => $request->id,
            'lecturer_id' => $users['dosen.kaprodi']->id,
            'supervised_at' => $supervisedAt->toDateTimeString(),
        ], [
            'notes' => 'Pembahasan ruang lingkup dan rancangan portal akademik.',
            'status' => 'completed',
        ]);

        foreach ([
            'mahasiswa.komti' => 'attended',
            'mahasiswa.asdos' => 'attended',
            'mahasiswa.reguler' => 'attended',
        ] as $username => $participation) {
            $this->firstOrCreate('supervision_record_participants', [
                'supervision_record_id' => $record->id,
                'student_id' => $users[$username]->id,
            ], ['participation_type' => $participation]);
        }

        $validation = $this->firstOrCreate('supervision_validations', [
            'supervision_record_id' => $record->id,
            'version_number' => 1,
        ], [
            'lecturer_id' => $users['dosen.kaprodi']->id,
            'status' => 'student_confirmed',
            'validated_at' => now(),
            'notes' => 'Catatan bimbingan menunggu tanggapan perwakilan kelompok.',
        ]);
        $response = $this->firstOrCreate('supervision_student_responses', [
            'supervision_validation_id' => $validation->id,
        ], [
            'student_id' => $users['mahasiswa.komti']->id,
            'response_status' => 'confirmed',
            'responded_at' => now(),
            'notes' => 'Tanggapan dikirim oleh perwakilan kelompok.',
        ]);
        if ($validation->status !== 'student_confirmed' && $response->response_status === 'confirmed') {
            DB::table('supervision_validations')->where('id', $validation->id)->update([
                'status' => 'student_confirmed',
                'updated_at' => now(),
            ]);
        }
        $this->firstOrCreate('supervision_admin_reviews', [
            'supervision_validation_id' => $validation->id,
            'admin_id' => $users['adminprodi']->id,
        ], [
            'status' => 'pending',
            'notes' => 'Pemeriksaan kelengkapan administratif.',
        ]);

        return compact('session', 'request', 'allocation', 'record', 'validation');
    }

    private function communicationData(array $users, object $project, array $master, object $validation): void
    {
        $announcement = $this->firstOrCreate('announcements', [
            'created_by' => $users['adminprodi']->id,
            'title' => 'Informasi jadwal bimbingan kelompok',
        ], [
            'announcement_category_id' => $master['category']->id,
            'body' => 'Silakan periksa jadwal bimbingan kelompok pada menu Bimbingan.',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $this->firstOrCreate('announcement_targets', [
            'announcement_id' => $announcement->id,
            'target_type' => 'project_assignment',
            'project_assignment_id' => $project->id,
        ]);

        foreach (['mahasiswa.komti', 'mahasiswa.asdos', 'mahasiswa.reguler'] as $username) {
            $this->firstOrCreate('notifications', [
                'user_id' => $users[$username]->id,
                'title' => 'Jadwal bimbingan kelompok',
            ], [
                'type' => 'supervision',
                'message' => 'Kelompok memiliki satu nomor antrean bimbingan bersama.',
                'data' => json_encode(['validation_id' => $validation->id]),
                'read_at' => null,
            ]);
        }
    }

    private function serviceData(array $users, array $master): void
    {
        $this->firstOrCreate('service_requests', [
            'reference_number' => 'LAY-2026-0001',
        ], [
            'service_type_id' => $master['serviceType']->id,
            'student_id' => $users['mahasiswa.reguler']->id,
            'purpose' => 'Permohonan surat keterangan aktif kuliah.',
            'status' => 'submitted',
        ]);
    }

    private function reservationData(User $creator, object $room, array $schedule, object $exam): void
    {
        foreach ([
            ['class_schedule_occurrence_id' => $schedule['classOccurrence']->id],
            ['practical_schedule_occurrence_id' => $schedule['practicalOccurrence']->id],
            ['exam_schedule_id' => $exam->id],
        ] as $owner) {
            $this->firstOrCreate('room_reservations', $owner, [
                'room_id' => $room->id,
                'created_by' => $creator->id,
                'status' => 'reserved',
                'notes' => 'Pemesanan ruang untuk kegiatan akademik.',
            ]);
        }
    }

    private function rowId(string $table, array $identity): int
    {
        $row = $this->find($table, $identity);
        if ($row === null) {
            throw new RuntimeException("Required demo row in [{$table}] is missing.");
        }

        return (int) $row->id;
    }

    private function firstOrCreate(string $table, array $identity, array $values = []): object
    {
        $existing = $this->find($table, $identity);
        if ($existing !== null) {
            return $existing;
        }

        $now = now();
        $id = DB::table($table)->insertGetId(array_merge($identity, $values, [
            'created_at' => $now,
            'updated_at' => $now,
        ]));

        return DB::table($table)->where('id', $id)->first()
            ?? throw new RuntimeException("Could not retrieve newly created demo row from [{$table}].");
    }

    private function find(string $table, array $identity): ?object
    {
        $query = DB::table($table);
        foreach ($identity as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }

        return $query->first();
    }
}
