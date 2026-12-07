<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\School;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MasterDataExcelExportTest extends TestCase
{
    protected School $schoolA;
    protected School $schoolB;
    protected User $adminA;
    protected User $wakaA;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'app.mode' => 'hosted',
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
            $table->string('role')->default('admin');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('fcm_token')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('setting_key');
            $table->text('setting_value')->nullable();
            $table->unsignedBigInteger('school_id')->default(0);
            $table->primary(['setting_key', 'school_id']);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('nama_shift');
            $table->string('kode_shift')->nullable();
            $table->string('jam_masuk')->nullable();
            $table->string('jam_pulang')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('default_shift_id')->nullable();
            $table->string('nama');
            $table->string('nip')->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('no_wa')->nullable();
            $table->string('uid_rfid')->nullable();
            $table->string('id_finger')->nullable();
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('nama_kelas');
            $table->string('tingkat')->nullable();
        });

        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('nama_mapel');
            $table->timestamps();
        });

        Schema::create('kelas_mapel', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kelas_id');
            $table->unsignedBigInteger('mapel_id');
        });

        Schema::create('jam_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('nama_jam');
            $table->integer('jam_ke')->nullable();
            $table->string('jam_mulai')->nullable();
            $table->string('jam_selesai')->nullable();
            $table->string('hari')->nullable();
            $table->integer('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jadwal_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('jam_pelajaran_id')->nullable();
            $table->unsignedBigInteger('jam_pelajaran_id_akhir')->nullable();
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedBigInteger('kelas_id')->nullable();
            $table->unsignedBigInteger('mapel_id')->nullable();
            $table->string('hari');
            $table->string('jam_ke')->nullable();
            $table->string('jam_mulai')->nullable();
            $table->string('jam_selesai')->nullable();
            $table->string('ruangan')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        $this->schoolA = School::create(['name' => 'SMK Export A', 'code' => 'SCH-EXPA', 'is_active' => true]);
        $this->schoolB = School::create(['name' => 'SMK Export B', 'code' => 'SCH-EXPB', 'is_active' => true]);

        $this->adminA = User::create([
            'full_name'     => 'Admin A',
            'username'      => 'admin_a',
            'email'         => 'admin_a@test.local',
            'password_hash' => Hash::make('secret123'),
            'role'          => 'admin',
            'school_id'     => $this->schoolA->id,
        ]);

        $this->wakaA = User::create([
            'full_name'     => 'Waka A',
            'username'      => 'waka_a',
            'email'         => 'waka_a@test.local',
            'password_hash' => Hash::make('secret123'),
            'role'          => 'waka_kurikulum',
            'school_id'     => $this->schoolA->id,
        ]);
    }

    private function loadSpreadsheetFromResponse($response)
    {
        $content = $response->streamedContent();
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmpPath, $content);
        try {
            return IOFactory::load($tmpPath);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_admin_can_export_guru_excel_scoped_to_school_and_search(): void
    {
        $shift = Shift::create([
            'school_id'  => $this->schoolA->id,
            'nama_shift' => 'Shift Pagi',
            'jam_masuk'  => '07:00',
            'jam_pulang' => '15:00',
        ]);

        $guruUser = User::create([
            'full_name'     => 'Budi Santoso',
            'username'      => 'budi_guru',
            'email'         => 'budi@test.local',
            'password_hash' => Hash::make('secret123'),
            'role'          => 'guru',
            'school_id'     => $this->schoolA->id,
        ]);

        Guru::create([
            'school_id'        => $this->schoolA->id,
            'user_id'          => $guruUser->id,
            'default_shift_id' => $shift->id,
            'nama'             => 'Budi Santoso',
            'nip'              => '198001012005011001',
            'no_wa'            => '081234567890',
            'tgl_lahir'        => '1980-01-01',
            'uid_rfid'         => 'RFID001',
            'id_finger'        => '12',
        ]);

        Guru::create([
            'school_id' => $this->schoolA->id,
            'nama'      => 'Siti Aminah',
            'no_wa'     => '089876543210',
        ]);

        // Other school's guru must NOT appear
        Guru::create([
            'school_id' => $this->schoolB->id,
            'nama'      => 'Guru Sekolah Lain',
            'no_wa'     => '081111111111',
        ]);

        $response = $this->actingAs($this->adminA)->get(route('guru.export'));
        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );

        $sheet = $this->loadSpreadsheetFromResponse($response)->getActiveSheet();
        $this->assertEquals('DATA GURU - SMK EXPORT A', $sheet->getCell('A1')->getValue());
        $this->assertEquals('Nama Lengkap', $sheet->getCell('B4')->getValue());
        $this->assertEquals('Budi Santoso', $sheet->getCell('B5')->getValue());
        $this->assertEquals('198001012005011001', $sheet->getCell('C5')->getValue());
        $this->assertEquals('budi_guru', $sheet->getCell('E5')->getValue());
        $this->assertEquals('Shift Pagi', $sheet->getCell('F5')->getValue());
        $this->assertEquals('Siti Aminah', $sheet->getCell('B6')->getValue());
        $this->assertNull($sheet->getCell('B7')->getValue());

        // Search filter works
        $filtered = $this->actingAs($this->adminA)->get(route('guru.export', ['search' => 'Siti']));
        $filteredSheet = $this->loadSpreadsheetFromResponse($filtered)->getActiveSheet();
        $this->assertEquals('Siti Aminah', $filteredSheet->getCell('B5')->getValue());
        $this->assertNull($filteredSheet->getCell('B6')->getValue());
    }

    public function test_admin_can_export_mapel_excel_scoped_to_school(): void
    {
        $kelas1 = Kelas::create(['school_id' => $this->schoolA->id, 'nama_kelas' => 'X RPL 1']);
        $kelas2 = Kelas::create(['school_id' => $this->schoolA->id, 'nama_kelas' => 'X RPL 2']);

        $mapel1 = Mapel::create(['school_id' => $this->schoolA->id, 'nama_mapel' => 'Matematika']);
        $mapel1->kelases()->sync([$kelas1->id, $kelas2->id]);

        Mapel::create(['school_id' => $this->schoolA->id, 'nama_mapel' => 'Bahasa Indonesia']);
        Mapel::create(['school_id' => $this->schoolB->id, 'nama_mapel' => 'Mapel Sekolah B']);

        $response = $this->actingAs($this->adminA)->get(route('mapel.export'));
        $response->assertStatus(200);

        $sheet = $this->loadSpreadsheetFromResponse($response)->getActiveSheet();
        $this->assertEquals('DATA MATA PELAJARAN - SMK EXPORT A', $sheet->getCell('A1')->getValue());
        $this->assertEquals('Nama Mata Pelajaran', $sheet->getCell('B4')->getValue());
        $this->assertEquals('Bahasa Indonesia', $sheet->getCell('B5')->getValue());
        $this->assertEquals(0, $sheet->getCell('C5')->getValue());
        $this->assertEquals('Matematika', $sheet->getCell('B6')->getValue());
        $this->assertEquals(2, $sheet->getCell('C6')->getValue());
        $this->assertEquals('X RPL 1, X RPL 2', $sheet->getCell('D6')->getValue());
        $this->assertNull($sheet->getCell('B7')->getValue());
    }

    public function test_can_export_jadwal_pelajaran_excel_with_filters_and_role_access(): void
    {
        $kelas = Kelas::create(['school_id' => $this->schoolA->id, 'nama_kelas' => 'XI TKJ 1']);
        $guru = Guru::create(['school_id' => $this->schoolA->id, 'nama' => 'Pak Ahmad', 'no_wa' => '081234560000']);
        $mapel = Mapel::create(['school_id' => $this->schoolA->id, 'nama_mapel' => 'Jaringan Komputer']);
        $jp = JamPelajaran::create([
            'school_id'   => $this->schoolA->id,
            'nama_jam'    => 'Jam 1',
            'jam_ke'      => 1,
            'jam_mulai'   => '07:15',
            'jam_selesai' => '08:00',
        ]);

        JadwalPelajaran::create([
            'school_id'        => $this->schoolA->id,
            'jam_pelajaran_id' => $jp->id,
            'guru_id'          => $guru->id,
            'kelas_id'         => $kelas->id,
            'mapel_id'         => $mapel->id,
            'hari'             => 'Selasa',
            'jam_ke'           => '1 - 2',
            'jam_mulai'        => '07:15:00',
            'jam_selesai'      => '08:45:00',
            'ruangan'          => 'Lab TKJ',
            'keterangan'       => 'Praktik',
        ]);

        JadwalPelajaran::create([
            'school_id'        => $this->schoolA->id,
            'jam_pelajaran_id' => $jp->id,
            'guru_id'          => $guru->id,
            'kelas_id'         => $kelas->id,
            'mapel_id'         => $mapel->id,
            'hari'             => 'Senin',
            'jam_ke'           => '1',
            'jam_mulai'        => '07:15:00',
            'jam_selesai'      => '08:00:00',
            'ruangan'          => 'R. Teori 2',
        ]);

        // Other school schedule must NOT appear
        JadwalPelajaran::create([
            'school_id'   => $this->schoolB->id,
            'hari'        => 'Senin',
            'jam_mulai'   => '07:00:00',
            'jam_selesai' => '08:00:00',
        ]);

        // Waka Kurikulum can export all schedules ordered Senin -> Selasa
        $response = $this->actingAs($this->wakaA)->get(route('jadwal-pelajaran.export'));
        $response->assertStatus(200);

        $sheet = $this->loadSpreadsheetFromResponse($response)->getActiveSheet();
        $this->assertEquals('JADWAL PEMBELAJARAN - SMK EXPORT A', $sheet->getCell('A1')->getValue());
        $this->assertEquals('Senin', $sheet->getCell('B5')->getValue());
        $this->assertEquals('Jam 1', $sheet->getCell('C5')->getValue());
        $this->assertEquals('07:15 - 08:00', $sheet->getCell('D5')->getValue());
        $this->assertEquals('XI TKJ 1', $sheet->getCell('E5')->getValue());
        $this->assertEquals('Jaringan Komputer', $sheet->getCell('F5')->getValue());
        $this->assertEquals('Pak Ahmad', $sheet->getCell('G5')->getValue());
        $this->assertEquals('Selasa', $sheet->getCell('B6')->getValue());
        $this->assertEquals('Lab TKJ', $sheet->getCell('H6')->getValue());
        $this->assertNull($sheet->getCell('B7')->getValue());

        // Filtered by hari=Selasa
        $filtered = $this->actingAs($this->adminA)->get(route('jadwal-pelajaran.export', ['hari' => 'Selasa']));
        $filteredSheet = $this->loadSpreadsheetFromResponse($filtered)->getActiveSheet();
        $this->assertEquals('Selasa', $filteredSheet->getCell('B5')->getValue());
        $this->assertNull($filteredSheet->getCell('B6')->getValue());
    }
}
