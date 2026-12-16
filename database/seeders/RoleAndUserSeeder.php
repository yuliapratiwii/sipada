<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = ['ADMIN_TU', 'PEGAWAI', 'KEPALA'];
        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // Hapus role VIEWER beserta akun bawaannya jika masih ada
        User::query()->where('email', 'viewer@bps16740.go.id')->delete();
        Role::query()->where('name', 'VIEWER')->delete();

        $password = Hash::make('password');

        // Akun default per peran + data pegawai organik BPS Kota Lubuklinggau (dari sheet 2026)
        $users = [
            [
                'name' => 'Admin Tata Usaha',
                'nip' => '199001012015031001',
                'email' => 'admin@bps16740.go.id',
                'jabatan' => 'Admin Tata Usaha',
                'golongan' => 'III/d',
                'role' => 'ADMIN_TU',
            ],
            [
                'name' => 'Resa Nurohman, S.Tr.Stat.',
                'nip' => '199807052022012001',
                'email' => 'pegawai@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/a',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Kepala BPS Kota Lubuklinggau',
                'nip' => '197805152002121002',
                'email' => 'kepala@bps16740.go.id',
                'jabatan' => 'Kepala BPS Kabupaten/Kota',
                'golongan' => 'IV/b',
                'role' => 'KEPALA',
            ],
            [
                'name' => 'Uray Naviandi, SST, M.Si.',
                'nip' => '198509112008011002',
                'email' => 'uray.naviandi@bps16740.go.id',
                'jabatan' => 'Kepala BPS Kota Lubuklinggau',
                'golongan' => 'IV/b',
                'role' => 'KEPALA',
            ],
            [
                'name' => 'Elvira Nurilia, SST, M.M.',
                'nip' => '198901212010122002',
                'email' => 'elvira.nurilia@bps16740.go.id',
                'jabatan' => 'Kasubbag Umum',
                'golongan' => 'IV/a',
                'role' => 'ADMIN_TU',
            ],
            [
                'name' => 'Muhammad Fathu Rahman, S.Tr.Stat.',
                'nip' => '200105042023101001',
                'email' => 'fathu.rahman@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/a',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Ade Suteja',
                'nip' => '198312232014061001',
                'email' => 'ade.suteja@bps16740.go.id',
                'jabatan' => 'Pengolah Data dan Informasi',
                'golongan' => 'II/d',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Tamara Bernadeta Saragih',
                'nip' => '199410062017012001',
                'email' => 'tamara.saragih@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Muda',
                'golongan' => 'III/c',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Novi Marlina, S.Si',
                'nip' => '198811082012122001',
                'email' => 'novi.marlina@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/b',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Niasari Sastro Putri',
                'nip' => '198412022008012005',
                'email' => 'niasari.putri@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Muda',
                'golongan' => 'III/d',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Raden Mulia, S.Tr.Stat.',
                'nip' => '199811052021041001',
                'email' => 'raden.mulia@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/b',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Luluk Indryas Mufida, S.Tr.Stat.',
                'nip' => '199502232019122001',
                'email' => 'luluk.mufida@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/b',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Muhammad Arif Hidayatullah, A.Md.T.',
                'nip' => '199812062024211003',
                'email' => 'arif.hidayatullah@bps16740.go.id',
                'jabatan' => 'Pranata Komputer Terampil',
                'golongan' => 'VII',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Muhammad Arya Septa Kovitra, S.Tr.Stat.',
                'nip' => '200109072023101003',
                'email' => 'arya.kovitra@bps16740.go.id',
                'jabatan' => 'Pranata Komputer Ahli Pertama',
                'golongan' => 'III/a',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Antarini, S.P',
                'nip' => '198109242005022001',
                'email' => 'antarini@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Muda',
                'golongan' => 'III/d',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Yessy Zaliah Purnama Sari, A.Md.',
                'nip' => '198805102010032001',
                'email' => 'yessy.sari@bps16740.go.id',
                'jabatan' => 'Statistisi Pelaksana Lanjutan',
                'golongan' => 'III/a',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Farid Octavianus, S.E., M.M',
                'nip' => '197810182011011002',
                'email' => 'farid.octavianus@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Muda',
                'golongan' => 'III/c',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Al Maratul Sholihah, SST, M.Si.',
                'nip' => '198408242008012009',
                'email' => 'al.maratul@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Muda',
                'golongan' => 'III/d',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Heryani, SST',
                'nip' => '198409192007012004',
                'email' => 'heryani@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Madya',
                'golongan' => 'IV/a',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Canggih Iman Sudrajat, SST, M.M',
                'nip' => '198801262010121003',
                'email' => 'canggih.sudrajat@bps16740.go.id',
                'jabatan' => 'Pranata Komputer Ahli Muda',
                'golongan' => 'III/d',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Dian Apriyani, S.Si',
                'nip' => '198512092010032002',
                'email' => 'dian.apriyani@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Muda',
                'golongan' => 'III/d',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Rinisti Ekaningrum, A.Md.Kb.N.',
                'nip' => '200004172022012007',
                'email' => 'rinisti.ekaningrum@bps16740.go.id',
                'jabatan' => 'Pranata Keuangan APBN Terampil',
                'golongan' => 'II/c',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Rian Adi Nugraha',
                'nip' => '199106022025211047',
                'email' => 'rian.nugraha@bps16740.go.id',
                'jabatan' => 'Operator Layanan Operasional',
                'golongan' => 'V',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Rissa Erviana, S.Tr.Stat.',
                'nip' => '200209232026032002',
                'email' => 'rissa.erviana@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/a',
                'role' => 'PEGAWAI',
            ],
            [
                'name' => 'Winda Aprilia, S.Tr.Stat.',
                'nip' => '199804042021042001',
                'email' => 'winda.aprilia@bps16740.go.id',
                'jabatan' => 'Statistisi Ahli Pertama',
                'golongan' => 'III/b',
                'role' => 'PEGAWAI',
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'aktif' => true,
                    'password' => $password,
                ])
            );

            $user->syncRoles([$role]);
        }
    }
}
