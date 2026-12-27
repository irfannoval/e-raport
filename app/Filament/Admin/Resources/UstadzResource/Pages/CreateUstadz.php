<?php

namespace App\Filament\Admin\Resources\UstadzResource\Pages;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\UstadzResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateUstadz extends CreateRecord
{
    protected static string $resource = UstadzResource::class;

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
                'role' => UserRole::Ustadz,
                'is_active' => $isActive,
            ]);
            $data['user_id'] = $user->id;
        }

        return $data;
    }
}
