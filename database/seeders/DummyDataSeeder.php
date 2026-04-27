<?php

namespace Database\Seeders;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pembayaran;
use App\Models\Pengajar;
use App\Models\PengajarAvailability;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $mapelList = [
            'Matematika Dasar',
            'Fisika',
            'Kimia',
        ];

        $mapelIds = [];
        foreach ($mapelList as $mapelName) {
            $mapel = MataPelajaran::firstOrCreate(['nama_mapel' => $mapelName]);
            $mapelIds[$mapelName] = $mapel->id;
        }

        $teachers = [
            [
                'name' => 'Dian Putri',
                'email' => 'dian.pengajar@edusmart.id',
                'mapel' => 'Matematika Dasar',
                'tingkat' => '10',
                'no_hp' => '081234560001',
                'pengalaman' => 'Pengajar matematika dengan pengalaman 5 tahun di bimbingan belajar.',
            ],
            [
                'name' => 'Raka Pratama',
                'email' => 'raka.pengajar@edusmart.id',
                'mapel' => 'Fisika',
                'tingkat' => '11',
                'no_hp' => '081234560002',
                'pengalaman' => 'Fokus pada pembelajaran konseptual dan latihan soal intensif.',
            ],
        ];

        $kelasList = [];
        foreach ($teachers as $teacher) {
            $user = User::updateOrCreate(
                ['email' => $teacher['email']],
                [
                    'name' => $teacher['name'],
                    'password' => Hash::make('password'),
                    'role' => 'pengajar',
                    'is_verified' => true,
                ]
            );

            $pengajar = Pengajar::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'no_hp' => $teacher['no_hp'],
                    'status' => 'accepted',
                    'mata_pelajaran_id' => $mapelIds[$teacher['mapel']] ?? null,
                    'tingkat' => $teacher['tingkat'],
                    'pengalaman' => $teacher['pengalaman'],
                ]
            );

            PengajarAvailability::firstOrCreate([
                'pengajar_id' => $pengajar->id,
                'hari' => 'Senin',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ], [
                'is_active' => true,
            ]);

            $kelas = Kelas::firstOrCreate(
                [
                    'nama_kelas' => 'Kelas ' . $teacher['tingkat'] . ' - ' . $teacher['mapel'],
                ],
                [
                    'kuota' => 8,
                    'pengajar_id' => $pengajar->id,
                    'mata_pelajaran_id' => $mapelIds[$teacher['mapel']] ?? null,
                ]
            );

            $kelasList[] = $kelas;

            Jadwal::firstOrCreate(
                ['kelas_id' => $kelas->id],
                [
                    'hari' => 'Senin',
                    'jam_mulai' => '09:00',
                    'jam_selesai' => '11:00',
                ]
            );
        }

        $students = [
            [
                'name' => 'Alya Putri',
                'email' => 'alya.siswa@edusmart.id',
                'tingkat' => '10',
                'no_hp' => '081234560101',
            ],
            [
                'name' => 'Nico Mahendra',
                'email' => 'nico.siswa@edusmart.id',
                'tingkat' => '11',
                'no_hp' => '081234560102',
            ],
        ];

        foreach ($students as $index => $student) {
            $user = User::updateOrCreate(
                ['email' => $student['email']],
                [
                    'name' => $student['name'],
                    'password' => Hash::make('password'),
                    'role' => 'siswa',
                    'is_verified' => true,
                    'tingkat' => $student['tingkat'],
                ]
            );

            $siswa = Siswa::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'no_hp' => $student['no_hp'],
                ]
            );

            if (!empty($kelasList[$index])) {
                DB::table('kelas_siswa')->updateOrInsert(
                    ['kelas_id' => $kelasList[$index]->id, 'siswa_id' => $siswa->id],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            Pembayaran::create([
                'siswa_id' => $siswa->id,
                'kelas_id' => $kelasList[$index]->id ?? null,
                'nominal' => 30000,
                'tanggal_bayar' => now()->subMonths(1)->toDateString(),
                'status' => $index === 0 ? 'berhasil' : 'pending',
                'metode' => 'Transfer Bank',
            ]);
        }
    }
}
