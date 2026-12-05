<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            [
                'role' => 'BPH',
                'nama' => 'Admin BPH',
                'email' => 'bph@himatif.test',
                'username' => 'bph',
            ],
            [
                'role' => 'Portal',
                'nama' => 'Admin Manset',
                'email' => 'manset@himatif.test',
                'username' => 'manset',
            ],
            [
                'role' => 'Danus Shop',
                'nama' => 'Admin Danus',
                'email' => 'danus@himatif.test',
                'username' => 'danus',
            ],
            [
                'role' => 'Infokom',
                'nama' => 'Admin Infokom',
                'email' => 'infokom@himatif.test',
                'username' => 'infokom',
            ],
        ];

        $password = Hash::make('pass123');

        foreach ($accounts as $account) {
            $role = Role::query()->firstOrCreate(['nama_role' => $account['role']]);

            $user = User::query()->firstOrNew(['email' => $account['email']]);

            if (! $user->exists) {
                $user->user_uuid = (string) Str::uuid();
            }

            $user->role_id = $role->role_id;
            $user->nama = $account['nama'];
            $user->username = $account['username'];
            $user->password = $password;
            $user->email_verified_at ??= now();
            $user->save();
        }
    }
}
