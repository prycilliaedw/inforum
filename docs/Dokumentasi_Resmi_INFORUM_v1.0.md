# INFORUM — Dokumentasi Resmi Proyek

**Informatics Unified Resource and Management**  
Platform Layanan Akademik dan Fasilitas Terintegrasi Program Studi Informatika, Universitas Bengkulu  
**Versi:** 1.0 — 15 Desember 2026  
**Baseline ERD:** 53 tabel

> Status: baseline rancangan final. Sinkronisasi 1:1 dengan migration/database aktif tetap harus dibuktikan melalui schema diff.

## Daftar Domain dan Tabel
### A. Authentication & User Management

- `roles` — Role utama pengguna. PK: id (PK); FK: —.
- `users` — Akun Super Admin, Administrasi Prodi, dosen, dan mahasiswa. PK: id (PK); FK: role_id → roles.id.
- `assignment_types` — Master penugasan tambahan: Kaprodi, Kepala Lab, Komti, Asdos. PK: id (PK); FK: —.
- `user_assignments` — Penugasan tambahan berdasarkan periode; bukan role utama. PK: id (PK); FK: user_id → users.id; assignment_type_id → assignment_types.id; academic_period_id → academic_periods.id.

### B. Academic Master Data

- `academic_periods` — Periode akademik/semester. PK: id (PK); FK: —.
- `cohorts` — Angkatan mahasiswa. PK: id (PK); FK: —.
- `class_sections` — Kelas A/B pada suatu angkatan. PK: id (PK); FK: cohort_id → cohorts.id.
- `practical_groups` — Kelompok praktikum pada angkatan terkait. PK: id (PK); FK: cohort_id → cohorts.id.
- `student_academic_records` — Riwayat penempatan akademik mahasiswa per periode. PK: id (PK); FK: student_id → users.id; academic_period_id → academic_periods.id; class_section_id → class_sections.id; practical_group_id → practical_groups.id (nullable).
- `courses` — Master mata kuliah dan SKS. PK: id (PK); FK: —.
- `course_offerings` — Penawaran mata kuliah untuk kelas pada periode tertentu. PK: id (PK); FK: course_id → courses.id; academic_period_id → academic_periods.id; class_section_id → class_sections.id.
- `course_instructors` — Dosen pengampu beserta teaching_period. PK: id (PK); FK: course_offering_id → course_offerings.id; lecturer_id → users.id.

### C. Operational Assignments & Projects

- `class_committees` — Penugasan Komti per kelas dan periode. PK: id (PK); FK: student_id → users.id; class_section_id → class_sections.id; academic_period_id → academic_periods.id.
- `practical_offerings` — Kegiatan praktikum yang berasal dari penawaran mata kuliah. PK: id (PK); FK: course_offering_id → course_offerings.id.
- `practical_group_assignments` — Kelompok yang mengikuti praktikum. PK: id (PK); FK: practical_offering_id → practical_offerings.id; practical_group_id → practical_groups.id.
- `practical_assistants` — Penugasan Asdos per praktikum. PK: id (PK); FK: practical_offering_id → practical_offerings.id; assistant_id → users.id.
- `project_types` — Jenis proyek: Capstone, KP/Internship, Tugas Akhir. PK: id (PK); FK: —.
- `project_assignments` — Satu entitas proyek individu atau kelompok. PK: id (PK); FK: project_type_id → project_types.id; academic_period_id → academic_periods.id.
- `project_assignment_members` — Anggota mahasiswa dalam proyek. PK: id (PK); FK: project_assignment_id → project_assignments.id; student_id → users.id.
- `project_supervisors` — Dosen pembimbing proyek. PK: id (PK); FK: project_assignment_id → project_assignments.id; lecturer_id → users.id.

### D. Schedule & Facilities

- `rooms` — Master ruang: 5 kelas, 4 laboratorium, 3 ruang sidang. PK: id (PK); FK: —.
- `class_schedule_series` — Pola jadwal kuliah berulang. PK: id (PK); FK: course_offering_id → course_offerings.id; course_instructor_id → course_instructors.id; class_committee_id → class_committees.id.
- `class_schedule_occurrences` — Kejadian jadwal kuliah pada tanggal aktual. PK: id (PK); FK: class_schedule_series_id → class_schedule_series.id.
- `practical_schedule_series` — Pola jadwal praktikum berulang. PK: id (PK); FK: practical_offering_id → practical_offerings.id; practical_group_assignment_id → practical_group_assignments.id; practical_assistant_id → practical_assistants.id.
- `practical_schedule_occurrences` — Kejadian jadwal praktikum pada tanggal aktual. PK: id (PK); FK: practical_schedule_series_id → practical_schedule_series.id.
- `room_reservations` — Reservasi ruangan dengan satu pemilik jadwal yang diwajibkan. PK: id (PK); FK: room_id → rooms.id; tepat satu FK pemilik: class_schedule_occurrence_id / practical_schedule_occurrence_id / exam_schedule_id; created_by → users.id.
- `class_schedule_histories` — Riwayat perubahan jadwal kuliah. PK: id (PK); FK: class_schedule_occurrence_id → class_schedule_occurrences.id; changed_by → users.id.
- `practical_schedule_histories` — Riwayat perubahan jadwal praktikum. PK: id (PK); FK: practical_schedule_occurrence_id → practical_schedule_occurrences.id; changed_by → users.id.

### E. Queue & Supervision

- `queue_sessions` — Sesi antrean bimbingan yang dibuka dosen. PK: id (PK); FK: lecturer_id → users.id.
- `queue_requests` — Pendaftaran antrean individu atau perwakilan proyek kelompok. PK: id (PK); FK: queue_session_id → queue_sessions.id; student_id → users.id; project_assignment_id → project_assignments.id (nullable).
- `queue_allocations` — Alokasi nomor dan prioritas antrean. PK: id (PK); FK: queue_request_id → queue_requests.id; assigned_by → users.id; queue_session_id → queue_sessions.id (untuk unique nomor sesi).
- `queue_status_histories` — Riwayat setiap perubahan status antrean. PK: id (PK); FK: queue_request_id → queue_requests.id; changed_by → users.id.
- `supervision_records` — Catatan satu sesi bimbingan proyek. PK: id (PK); FK: project_assignment_id → project_assignments.id; queue_request_id → queue_requests.id; lecturer_id → users.id.
- `supervision_record_participants` — Mahasiswa yang benar-benar hadir. PK: id (PK); FK: supervision_record_id → supervision_records.id; student_id → users.id.
- `supervision_validations` — Validasi akademik dosen dengan versi. PK: id (PK); FK: supervision_record_id → supervision_records.id; lecturer_id → users.id.
- `supervision_student_responses` — Respons mahasiswa terhadap versi validasi tertentu. PK: id (PK); FK: supervision_validation_id → supervision_validations.id; student_id → users.id.
- `supervision_discrepancies` — Ketidaksesuaian yang harus diselesaikan sebelum finalisasi. PK: id (PK); FK: supervision_validation_id → supervision_validations.id; reported_by → users.id.
- `supervision_admin_reviews` — Pemeriksaan kelengkapan administratif oleh Administrasi Prodi. PK: id (PK); FK: supervision_validation_id → supervision_validations.id; admin_id → users.id.

### F. Administrative Services & Examinations

- `service_types` — Master jenis layanan administrasi. PK: id (PK); FK: —.
- `service_requests` — Permohonan layanan mahasiswa. PK: id (PK); FK: student_id → users.id; service_type_id → service_types.id; processed_by → users.id (nullable).
- `exam_registrations` — Pendaftaran ujian/sidang berbasis proyek (bukan per mahasiswa anggota). PK: id (PK); FK: project_assignment_id → project_assignments.id; documents_verified_by → users.id (nullable).
- `exam_schedules` — Jadwal seminar/sidang dan ruang. PK: id (PK); FK: exam_registration_id → exam_registrations.id; created_by → users.id.
- `exam_participants` — Peserta, pembimbing, dan penguji pada jadwal. PK: id (PK); FK: exam_schedule_id → exam_schedules.id; user_id → users.id.

### G. CMS, Announcements & Notifications

- `cms_pages` — Halaman konten website publik. PK: id (PK); FK: updated_by → users.id.
- `cms_media` — Media/logo/gambar CMS. PK: id (PK); FK: uploaded_by → users.id.
- `announcement_categories` — Kategori pengumuman akademik. PK: id (PK); FK: —.
- `announcements` — Konten pengumuman akademik. PK: id (PK); FK: category_id → announcement_categories.id; created_by → users.id.
- `announcement_targets` — Target pengumuman dengan FK spesifik. PK: id (PK); FK: announcement_id → announcements.id; satu FK target sesuai target_type.
- `announcement_reads` — Status baca pengumuman per pengguna. PK: id (PK); FK: announcement_id → announcements.id; user_id → users.id.
- `notifications` — Notifikasi in-app per penerima. PK: id (PK); FK: user_id → users.id.

### H. System Management

- `activity_logs` — Jejak aktivitas penting. PK: id (PK); FK: user_id → users.id (nullable sesuai kebutuhan sistem).
- `import_batches` — Riwayat proses impor data. PK: id (PK); FK: imported_by → users.id.
- `import_errors` — Kesalahan impor per baris. PK: id (PK); FK: import_batch_id → import_batches.id.

## ERD Overview (Mermaid)

```mermaid
erDiagram
    ROLES {
        bigint id PK
    }
    USERS {
        bigint id PK
    }
    ASSIGNMENT_TYPES {
        bigint id PK
    }
    USER_ASSIGNMENTS {
        bigint id PK
    }
    ACADEMIC_PERIODS {
        bigint id PK
    }
    COHORTS {
        bigint id PK
    }
    CLASS_SECTIONS {
        bigint id PK
    }
    PRACTICAL_GROUPS {
        bigint id PK
    }
    STUDENT_ACADEMIC_RECORDS {
        bigint id PK
    }
    COURSES {
        bigint id PK
    }
    COURSE_OFFERINGS {
        bigint id PK
    }
    COURSE_INSTRUCTORS {
        bigint id PK
    }
    CLASS_COMMITTEES {
        bigint id PK
    }
    PRACTICAL_OFFERINGS {
        bigint id PK
    }
    PRACTICAL_GROUP_ASSIGNMENTS {
        bigint id PK
    }
    PRACTICAL_ASSISTANTS {
        bigint id PK
    }
    PROJECT_TYPES {
        bigint id PK
    }
    PROJECT_ASSIGNMENTS {
        bigint id PK
    }
    PROJECT_ASSIGNMENT_MEMBERS {
        bigint id PK
    }
    PROJECT_SUPERVISORS {
        bigint id PK
    }
    ROOMS {
        bigint id PK
    }
    CLASS_SCHEDULE_SERIES {
        bigint id PK
    }
    CLASS_SCHEDULE_OCCURRENCES {
        bigint id PK
    }
    PRACTICAL_SCHEDULE_SERIES {
        bigint id PK
    }
    PRACTICAL_SCHEDULE_OCCURRENCES {
        bigint id PK
    }
    ROOM_RESERVATIONS {
        bigint id PK
    }
    CLASS_SCHEDULE_HISTORIES {
        bigint id PK
    }
    PRACTICAL_SCHEDULE_HISTORIES {
        bigint id PK
    }
    QUEUE_SESSIONS {
        bigint id PK
    }
    QUEUE_REQUESTS {
        bigint id PK
    }
    QUEUE_ALLOCATIONS {
        bigint id PK
    }
    QUEUE_STATUS_HISTORIES {
        bigint id PK
    }
    SUPERVISION_RECORDS {
        bigint id PK
    }
    SUPERVISION_RECORD_PARTICIPANTS {
        bigint id PK
    }
    SUPERVISION_VALIDATIONS {
        bigint id PK
    }
    SUPERVISION_STUDENT_RESPONSES {
        bigint id PK
    }
    SUPERVISION_DISCREPANCIES {
        bigint id PK
    }
    SUPERVISION_ADMIN_REVIEWS {
        bigint id PK
    }
    SERVICE_TYPES {
        bigint id PK
    }
    SERVICE_REQUESTS {
        bigint id PK
    }
    EXAM_REGISTRATIONS {
        bigint id PK
    }
    EXAM_SCHEDULES {
        bigint id PK
    }
    EXAM_PARTICIPANTS {
        bigint id PK
    }
    CMS_PAGES {
        bigint id PK
    }
    CMS_MEDIA {
        bigint id PK
    }
    ANNOUNCEMENT_CATEGORIES {
        bigint id PK
    }
    ANNOUNCEMENTS {
        bigint id PK
    }
    ANNOUNCEMENT_TARGETS {
        bigint id PK
    }
    ANNOUNCEMENT_READS {
        bigint id PK
    }
    NOTIFICATIONS {
        bigint id PK
    }
    ACTIVITY_LOGS {
        bigint id PK
    }
    IMPORT_BATCHES {
        bigint id PK
    }
    IMPORT_ERRORS {
        bigint id PK
    }
    ROLES ||--o{ USERS : "1:N"
    USERS ||--o{ USER_ASSIGNMENTS : "1:N"
    ASSIGNMENT_TYPES ||--o{ USER_ASSIGNMENTS : "1:N"
    ACADEMIC_PERIODS ||--o{ USER_ASSIGNMENTS : "1:N"
    COHORTS ||--o{ CLASS_SECTIONS : "1:N"
    COHORTS ||--o{ PRACTICAL_GROUPS : "1:N"
    USERS ||--o{ STUDENT_ACADEMIC_RECORDS : "1:N"
    ACADEMIC_PERIODS ||--o{ STUDENT_ACADEMIC_RECORDS : "1:N"
    CLASS_SECTIONS ||--o{ STUDENT_ACADEMIC_RECORDS : "1:N"
    PRACTICAL_GROUPS ||--o{ STUDENT_ACADEMIC_RECORDS : "0..1:N"
    COURSES ||--o{ COURSE_OFFERINGS : "1:N"
    ACADEMIC_PERIODS ||--o{ COURSE_OFFERINGS : "1:N"
    CLASS_SECTIONS ||--o{ COURSE_OFFERINGS : "1:N"
    COURSE_OFFERINGS ||--o{ COURSE_INSTRUCTORS : "1:N"
    USERS ||--o{ COURSE_INSTRUCTORS : "1:N"
    USERS ||--o{ CLASS_COMMITTEES : "1:N"
    CLASS_SECTIONS ||--o{ CLASS_COMMITTEES : "1:N"
    ACADEMIC_PERIODS ||--o{ CLASS_COMMITTEES : "1:N"
    COURSE_OFFERINGS ||--o{ PRACTICAL_OFFERINGS : "1:N"
    PRACTICAL_OFFERINGS ||--o{ PRACTICAL_GROUP_ASSIGNMENTS : "1:N"
    PRACTICAL_GROUPS ||--o{ PRACTICAL_GROUP_ASSIGNMENTS : "1:N"
    PRACTICAL_OFFERINGS ||--o{ PRACTICAL_ASSISTANTS : "1:N"
    USERS ||--o{ PRACTICAL_ASSISTANTS : "1:N"
    PROJECT_TYPES ||--o{ PROJECT_ASSIGNMENTS : "1:N"
    ACADEMIC_PERIODS ||--o{ PROJECT_ASSIGNMENTS : "1:N"
    PROJECT_ASSIGNMENTS ||--o{ PROJECT_ASSIGNMENT_MEMBERS : "1:N"
    USERS ||--o{ PROJECT_ASSIGNMENT_MEMBERS : "1:N"
    PROJECT_ASSIGNMENTS ||--o{ PROJECT_SUPERVISORS : "1:N"
    USERS ||--o{ PROJECT_SUPERVISORS : "1:N"
    COURSE_OFFERINGS ||--o{ CLASS_SCHEDULE_SERIES : "1:N"
    COURSE_INSTRUCTORS ||--o{ CLASS_SCHEDULE_SERIES : "1:N"
    CLASS_COMMITTEES ||--o{ CLASS_SCHEDULE_SERIES : "1:N"
    CLASS_SCHEDULE_SERIES ||--o{ CLASS_SCHEDULE_OCCURRENCES : "1:N"
    PRACTICAL_OFFERINGS ||--o{ PRACTICAL_SCHEDULE_SERIES : "1:N"
    PRACTICAL_GROUP_ASSIGNMENTS ||--o{ PRACTICAL_SCHEDULE_SERIES : "1:N"
    PRACTICAL_ASSISTANTS ||--o{ PRACTICAL_SCHEDULE_SERIES : "1:N"
    PRACTICAL_SCHEDULE_SERIES ||--o{ PRACTICAL_SCHEDULE_OCCURRENCES : "1:N"
    ROOMS ||--o{ ROOM_RESERVATIONS : "1:N"
    CLASS_SCHEDULE_OCCURRENCES ||--o| ROOM_RESERVATIONS : "1:0..1"
    PRACTICAL_SCHEDULE_OCCURRENCES ||--o| ROOM_RESERVATIONS : "1:0..1"
    EXAM_SCHEDULES ||--o| ROOM_RESERVATIONS : "1:0..1"
    CLASS_SCHEDULE_OCCURRENCES ||--o{ CLASS_SCHEDULE_HISTORIES : "1:N"
    PRACTICAL_SCHEDULE_OCCURRENCES ||--o{ PRACTICAL_SCHEDULE_HISTORIES : "1:N"
    USERS ||--o{ QUEUE_SESSIONS : "1:N"
    QUEUE_SESSIONS ||--o{ QUEUE_REQUESTS : "1:N"
    USERS ||--o{ QUEUE_REQUESTS : "1:N"
    PROJECT_ASSIGNMENTS ||--o{ QUEUE_REQUESTS : "0..1:N"
    QUEUE_REQUESTS ||--o| QUEUE_ALLOCATIONS : "1:0..1"
    QUEUE_SESSIONS ||--o{ QUEUE_ALLOCATIONS : "1:N"
    QUEUE_REQUESTS ||--o{ QUEUE_STATUS_HISTORIES : "1:N"
    PROJECT_ASSIGNMENTS ||--o{ SUPERVISION_RECORDS : "1:N"
    QUEUE_REQUESTS ||--o| SUPERVISION_RECORDS : "1:0..N"
    USERS ||--o{ SUPERVISION_RECORDS : "1:N"
    SUPERVISION_RECORDS ||--o{ SUPERVISION_RECORD_PARTICIPANTS : "1:N"
    USERS ||--o{ SUPERVISION_RECORD_PARTICIPANTS : "1:N"
    SUPERVISION_RECORDS ||--o{ SUPERVISION_VALIDATIONS : "1:N"
    SUPERVISION_VALIDATIONS ||--o{ SUPERVISION_STUDENT_RESPONSES : "1:N"
    SUPERVISION_VALIDATIONS ||--o{ SUPERVISION_DISCREPANCIES : "1:N"
    SUPERVISION_VALIDATIONS ||--o{ SUPERVISION_ADMIN_REVIEWS : "1:N"
    SERVICE_TYPES ||--o{ SERVICE_REQUESTS : "1:N"
    USERS ||--o{ SERVICE_REQUESTS : "1:N"
    PROJECT_ASSIGNMENTS ||--o{ EXAM_REGISTRATIONS : "1:N"
    EXAM_REGISTRATIONS ||--o{ EXAM_SCHEDULES : "1:N"
    EXAM_SCHEDULES ||--o{ EXAM_PARTICIPANTS : "1:N"
    USERS ||--o{ EXAM_PARTICIPANTS : "1:N"
    ANNOUNCEMENT_CATEGORIES ||--o{ ANNOUNCEMENTS : "1:N"
    USERS ||--o{ ANNOUNCEMENTS : "1:N"
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_TARGETS : "1:N"
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_READS : "1:N"
    USERS ||--o{ ANNOUNCEMENT_READS : "1:N"
    USERS ||--o{ NOTIFICATIONS : "1:N"
    USERS ||--o{ CMS_PAGES : "1:N"
    USERS ||--o{ CMS_MEDIA : "1:N"
    USERS ||--o{ ACTIVITY_LOGS : "1:N"
    USERS ||--o{ IMPORT_BATCHES : "1:N"
    IMPORT_BATCHES ||--o{ IMPORT_ERRORS : "1:N"
```

## Aturan bisnis dan constraint
- Empat role utama: `super_admin`, `admin` (label UI: Administrasi Prodi), `lecturer`, `student`.
- Kaprodi/Kepala Lab adalah penugasan dosen; Komti/Asdos adalah penugasan mahasiswa.
- Proyek individu tepat satu anggota; proyek kelompok mengikuti batas anggota jenis proyek.
- Antrean kelompok memiliki satu pendaftaran dan satu nomor; notifikasi menjangkau semua anggota.
- Jadwal series terpisah dari occurrence aktual.
- Reservasi memiliki tepat satu FK pemilik: occurrence kelas, occurrence praktikum, atau jadwal ujian.
- Target pengumuman menggunakan FK target spesifik dan CHECK sesuai `target_type`.
- Respons mahasiswa mengacu pada versi `supervision_validation`.
- Data prototipe bersifat sintetis; tidak terintegrasi dengan SIAKAD.