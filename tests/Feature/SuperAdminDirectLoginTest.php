<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SuperAdminDirectLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('school');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password_hash')->nullable();
            $table->string('plain_password')->nullable();
            $table->string('role')->default('student');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('fcm_token')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->default(0);
            $table->string('setting_key');
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
    }

    public function test_super_admin_can_direct_login_to_school_admin_and_leave(): void
    {
        $superAdmin = User::create([
            'full_name' => 'Super Admin',
            'username' => 'superadmin_test',
            'email' => 'super@example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'super_admin',
        ]);

        $school = School::create([
            'name' => 'SMK Contoh',
            'type' => 'school',
            'code' => 'SCH-TEST1',
            'is_active' => true,
        ]);

        $schoolAdmin = User::create([
            'full_name' => 'Admin SMK Contoh',
            'username' => 'admin_smk',
            'email' => 'admin@smk.example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'admin',
            'school_id' => $school->id,
        ]);

        $response = $this->actingAs($superAdmin)
            ->post(route('super-admin.schools.direct-login', $school));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($schoolAdmin);
        $this->assertEquals($superAdmin->id, session('impersonator_id'));

        $leaveResponse = $this->post(route('super-admin.leave-impersonate'));

        $leaveResponse->assertRedirect(route('super-admin.schools.index'));
        $this->assertAuthenticatedAs($superAdmin);
        $this->assertNull(session('impersonator_id'));
    }

    public function test_super_admin_can_direct_login_to_specific_school_admin(): void
    {
        $superAdmin = User::create([
            'full_name' => 'Super Admin',
            'username' => 'superadmin_test2',
            'email' => 'super2@example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'super_admin',
        ]);

        $school = School::create([
            'name' => 'SMA Contoh',
            'type' => 'school',
            'code' => 'SCH-TEST2',
            'is_active' => true,
        ]);

        $firstAdmin = User::create([
            'full_name' => 'Admin Pertama',
            'username' => 'admin_1',
            'email' => 'admin1@sma.example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'admin',
            'school_id' => $school->id,
        ]);

        $secondAdmin = User::create([
            'full_name' => 'Admin Kedua',
            'username' => 'admin_2',
            'email' => 'admin2@sma.example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'admin',
            'school_id' => $school->id,
        ]);

        $response = $this->actingAs($superAdmin)
            ->post(route('super-admin.schools.admins.direct-login', [$school, $secondAdmin]));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($secondAdmin);
        $this->assertNotEquals($firstAdmin->id, auth()->id());
    }

    public function test_non_super_admin_cannot_use_direct_login(): void
    {
        $school = School::create([
            'name' => 'SMP Contoh',
            'type' => 'school',
            'code' => 'SCH-TEST3',
            'is_active' => true,
        ]);

        $schoolAdmin = User::create([
            'full_name' => 'Admin SMP',
            'username' => 'admin_smp',
            'email' => 'admin@smp.example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'admin',
            'school_id' => $school->id,
        ]);

        $response = $this->actingAs($schoolAdmin)
            ->post(route('super-admin.schools.direct-login', $school));

        $response->assertRedirect(route('dashboard'));
        $this->assertNull(session('impersonator_id'));
    }

    public function test_direct_login_fails_gracefully_when_school_has_no_admin(): void
    {
        $superAdmin = User::create([
            'full_name' => 'Super Admin',
            'username' => 'superadmin_test4',
            'email' => 'super4@example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'super_admin',
        ]);

        $school = School::create([
            'name' => 'Sekolah Tanpa Admin',
            'type' => 'school',
            'code' => 'SCH-TEST4',
            'is_active' => true,
        ]);

        $response = $this->actingAs($superAdmin)
            ->from(route('super-admin.schools.index'))
            ->post(route('super-admin.schools.direct-login', $school));

        $response->assertRedirect(route('super-admin.schools.index'));
        $response->assertSessionHas('error');
        $this->assertAuthenticatedAs($superAdmin);
    }

    public function test_direct_login_to_mismatched_admin_returns_404(): void
    {
        $superAdmin = User::create([
            'full_name' => 'Super Admin',
            'username' => 'superadmin_test5',
            'email' => 'super5@example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'super_admin',
        ]);

        $schoolA = School::create([
            'name' => 'Sekolah A',
            'type' => 'school',
            'code' => 'SCH-TESTA',
            'is_active' => true,
        ]);

        $schoolB = School::create([
            'name' => 'Sekolah B',
            'type' => 'school',
            'code' => 'SCH-TESTB',
            'is_active' => true,
        ]);

        $adminB = User::create([
            'full_name' => 'Admin B',
            'username' => 'admin_b',
            'email' => 'adminb@example.com',
            'password_hash' => Hash::make('secret123'),
            'role' => 'admin',
            'school_id' => $schoolB->id,
        ]);

        $response = $this->actingAs($superAdmin)
            ->post(route('super-admin.schools.admins.direct-login', [$schoolA, $adminB]));

        $response->assertStatus(404);
        $this->assertAuthenticatedAs($superAdmin);
    }
}
