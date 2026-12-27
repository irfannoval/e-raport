<?php

namespace App\Filament\Admin\Resources\WaliSantriResource\Pages;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\WaliSantriResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateWaliSantri extends CreateRecord
{
    protected static string $resource = WaliSantriResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $username = trim((string) ($data['account_username'] ?? ''));
        $password = (string) ($data['account_password'] ?? '');
        $isActive = (bool) ($data['account_is_active'] ?? true);

        unset($data['account_username'], $data['account_password'], $data['account_is_active']);

        if ($username !== '' && $password !== '') {
            $user = User::create([
                'name' => $data['nama'],
                'username' => $username,
                'password' => Hash::make($password),
                'role' => UserRole::Wali,
                'is_active' => $isActive,
            ]);
            $data['user_id'] = $user->id;
        }

        return $data;
    }
}
