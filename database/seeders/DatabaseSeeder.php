<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('roles')->insert([
            ['name' => 'super_admin', 'label' => 'Super Admin', 'description' => 'Mengelola seluruh sistem.'],
            ['name' => 'admin', 'label' => 'Administrasi Prodi', 'description' => 'Mengelola layanan operasional program studi.'],
            ['name' => 'lecturer', 'label' => 'Dosen', 'description' => 'Mengelola aktivitas akademik dosen.'],
            ['name' => 'student', 'label' => 'Mahasiswa', 'description' => 'Mengakses layanan akademik mahasiswa.'],
        ]);

        DB::table('users')->insert([
            'role_id' => DB::table('roles')->where('name', 'super_admin')->value('id'),
            'name' => 'Fajar Nugraha Pratama',
            'username' => 'STF-0001',
            'email' => 'fajar.pratama@example.test',
            'password' => Hash::make('14021985'),
            'must_change_password' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('assignment_types')->insert([
            ['code' => 'kaprodi', 'name' => 'Kepala Program Studi'],
            ['code' => 'kepala_lab', 'name' => 'Kepala Laboratorium'],
            ['code' => 'komti', 'name' => 'Komisaris Tingkat'],
            ['code' => 'asdos', 'name' => 'Asisten Dosen'],
        ]);

        DB::table('project_types')->insert([
            ['code' => 'capstone', 'name' => 'Capstone Project', 'min_members' => 1, 'max_members' => 5, 'is_active' => true],
            ['code' => 'internship', 'name' => 'Kerja Praktik', 'min_members' => 1, 'max_members' => 3, 'is_active' => true],
            ['code' => 'thesis', 'name' => 'Tugas Akhir', 'min_members' => 1, 'max_members' => 1, 'is_active' => true],
        ]);

        DB::table('service_types')->insert([
            ['code' => 'active_student_letter', 'name' => 'Surat Keterangan Aktif'],
            ['code' => 'academic_letter', 'name' => 'Surat Pengantar Akademik'],
            ['code' => 'other', 'name' => 'Layanan Administrasi Lainnya'],
        ]);

        DB::table('announcement_categories')->insert([
            ['name' => 'Akademik', 'color' => 'blue'],
            ['name' => 'Administrasi', 'color' => 'amber'],
            ['name' => 'Umum', 'color' => 'gray'],
        ]);
    }
}
