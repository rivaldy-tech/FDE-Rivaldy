<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Facades\Filament;
use SensitiveParameter;

class Login extends FilamentLogin
{
    public function getHeading(): string | \Illuminate\Contracts\Support\Htmlable | null
    {
        return $this->userUndertakingMultiFactorAuthentication ? parent::getHeading() : 'Selamat datang';
    }

    public function getSubheading(): string | \Illuminate\Contracts\Support\Htmlable | null
    {
        return $this->userUndertakingMultiFactorAuthentication ? parent::getSubheading() : 'Masuk untuk mengelola katalog buku Anda.';
    }

    protected function getEmailFormComponent(): \Filament\Schemas\Components\Component
    {
        return parent::getEmailFormComponent()->label('Email')->placeholder('nama@contoh.com');
    }

    protected function getPasswordFormComponent(): \Filament\Schemas\Components\Component
    {
        return parent::getPasswordFormComponent()->label('Kata sandi')->placeholder('Masukkan kata sandi');
    }

    protected function getRememberFormComponent(): \Filament\Schemas\Components\Component
    {
        return parent::getRememberFormComponent()->label('Ingat saya');
    }

    protected function getAuthenticateFormAction(): \Filament\Actions\Action
    {
        return parent::getAuthenticateFormAction()->label('Masuk');
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return ['email_normalized' => User::normalizeEmail($data['email']), 'password' => $data['password']];
    }

    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();
        if ($response !== null && ($user = Filament::auth()->user()) instanceof User) {
            $user->forceFill(['last_login_at' => now()])->save();
        }
        return $response;
    }
}
