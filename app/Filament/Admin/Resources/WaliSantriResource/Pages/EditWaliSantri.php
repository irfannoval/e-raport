<?php

namespace App\Filament\Admin\Resources\WaliSantriResource\Pages;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\WaliSantriResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EditWaliSantri extends EditRecord
{
    protected static string $resource = WaliSantriResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = $this->record->user;
        $data['account_username'] = $user?->username;
        $data['account_is_active'] = $user?->is_active ?? true;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $username = trim((string) ($data['account_username'] ?? ''));
        $password = (string) ($data['account_password'] ?? '');
        $isActive = (bool) ($data['account_is_active'] ?? true);

        unset($data['account_username'], $data['account_password'], $data['account_is_active']);

        if ($username !== '') {
            if ($password !== '' && strlen($password) < 8) {
                throw ValidationException::withMessages([
                    'data.account_password' => 'Kata sandi minimal 8 karakter.',
                ]);
            }

            if ($this->record->user) {
                $payload = [
                    'name' => $data['nama'],
                    'username' => $username,
                    'is_active' => $isActive,
                ];
                if ($password !== '') {
                    $payload['password'] = Hash::make($password);
                }
                $this->record->user->update($payload);
            } else {
                if ($password === '') {
                    throw ValidationException::withMessages([
                        'data.account_password' => 'Kata sandi minimal 8 karakter wajib diisi untuk membuat akun baru.',
                    ]);
                }

                $user = User::create([
                    'name' => $data['nama'],
                    'username' => $username,
                    'password' => Hash::make($password),
                    'role' => UserRole::Wali,
                    'is_active' => $isActive,
                ]);
                $data['user_id'] = $user->id;
            }
        }

        return $data;
    }
}
