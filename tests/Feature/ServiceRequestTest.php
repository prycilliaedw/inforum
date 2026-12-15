<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    public function test_student_can_submit_and_only_view_their_own_service_requests(): void
    {
        $student = $this->makeUser('student', 'student.one');
        $otherStudent = $this->makeUser('student', 'student.two');
        $serviceTypeId = DB::table('service_types')->insertGetId([
            'code' => 'academic_letter',
            'name' => 'Surat Akademik',
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->post(route('student.service-requests.store'), [
                'service_type_id' => $serviceTypeId,
                'purpose' => 'Surat keterangan aktif untuk keperluan demo.',
            ])
            ->assertRedirect();

        $requestId = DB::table('service_requests')->where('student_id', $student->id)->value('id');
        $this->get(route('student.service-requests.show', $requestId))->assertOk()->assertSee('Surat Akademik');
        $this->actingAs($otherStudent)
            ->get(route('student.service-requests.show', $requestId))
            ->assertNotFound();

        $this->assertDatabaseHas('service_requests', [
            'id' => $requestId,
            'student_id' => $student->id,
            'status' => 'submitted',
        ]);
    }

    public function test_admin_prodi_can_process_request_and_notify_its_student(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $student = $this->makeUser('student', 'student.one');
        $serviceTypeId = DB::table('service_types')->insertGetId([
            'code' => 'active_letter',
            'name' => 'Surat Aktif',
            'is_active' => true,
        ]);
        $requestId = DB::table('service_requests')->insertGetId([
            'service_type_id' => $serviceTypeId,
            'student_id' => $student->id,
            'reference_number' => 'SR-TEST-1',
            'purpose' => 'Keperluan pengujian.',
            'status' => 'submitted',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.service-requests.update', $requestId), [
                'status' => 'completed',
                'admin_notes' => 'Selesai diproses.',
            ])
            ->assertRedirect(route('admin.service-requests.show', $requestId));

        $this->assertDatabaseHas('service_requests', [
            'id' => $requestId,
            'status' => 'completed',
            'processed_by' => $admin->id,
            'admin_notes' => 'Selesai diproses.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'type' => 'service_request',
        ]);
    }

    public function test_rejected_request_requires_a_reason_and_admin_cannot_manage_user_accounts(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $student = $this->makeUser('student', 'student.one');
        $typeId = DB::table('service_types')->insertGetId([
            'code' => 'other',
            'name' => 'Layanan lain',
            'is_active' => true,
        ]);
        $requestId = DB::table('service_requests')->insertGetId([
            'service_type_id' => $typeId,
            'student_id' => $student->id,
            'reference_number' => 'SR-TEST-2',
            'purpose' => 'Keperluan pengujian.',
            'status' => 'submitted',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.service-requests.update', $requestId), [
                'status' => 'rejected',
                'admin_notes' => '',
            ])
            ->assertSessionHasErrors('admin_notes');

        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_student_cannot_access_admin_request_queue(): void
    {
        $student = $this->makeUser('student', 'student.one');

        $this->actingAs($student)
            ->get(route('admin.service-requests.index'))
            ->assertForbidden();
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $roleName],
            ['label' => ucfirst(str_replace('_', ' ', $roleName))]
        );

        return User::create([
            'role_id' => $role->id,
            'name' => ucfirst(str_replace('.', ' ', $username)),
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }
}
