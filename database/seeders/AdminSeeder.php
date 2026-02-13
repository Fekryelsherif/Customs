<?php


namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminSeeder extends Seeder
{
public function run(): void
{
        //  إنشاء الأدمن أو استرجاعه لو موجود
        $admin = User::firstOrCreate(
        ['user_name' => 'admin'],
        [
        'name' => 'System Admin',
        'password' => Hash::make('admin123'),
        'type' => 'admin',
        ]
        );

        // إنشاء التوكن (لو مش موجود بالفعل)
        $token = $admin->createToken('admin_token')->plainTextToken;

        //  حفظ التوكن داخل storage/app/admin_token.txt
        Storage::disk('local')->put('admin_token.txt', $token);

        //  رسالة نجاح في CLI
        $this->command->info('✅ Admin created successfully!');
        $this->command->info('🪪 Token saved in storage/app/admin_token.txt');
        }
}