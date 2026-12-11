<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Role;
use App\Models\User;
use App\Services\UserAccountService;
use App\Services\UserRoleService;
use Filament\Actions\Action;
use Filament\Forms\Components\{Select, TextInput, Toggle};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\{IconColumn, TextColumn};
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationLabel = 'Akses pengguna';
    protected static ?string $modelLabel = 'pengguna';

    public static function roleOptions(): array
    {
        return Role::query()->where('guard_name', 'web')->where('is_predefined', true)->pluck('name', 'name')->all();
    }

    public static function createAccountAction(): Action
    {
        return Action::make('createAccount')->label('Buat pengguna')->visible(fn () => Gate::allows('create', User::class))
            ->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255),
                TextInput::make('password')->label('Kata sandi awal')->password()->required()->minLength(12)->maxLength(72),
                Select::make('roles')->label('Peran')->multiple()->options(fn () => self::roleOptions())->default(['viewer'])->helperText('Jika kosong, peran viewer digunakan.'),
            ])->action(function (array $data): void {
                app(UserAccountService::class)->create(auth()->user(), $data);
                Notification::make()->success()->title('Pengguna dibuat')->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nama')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('roles.name')->label('Peran')->badge(),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
            TextColumn::make('last_login_at')->label('Login terakhir')->dateTime()->placeholder('Belum masuk'),
        ])->recordActions([
            Action::make('roles')->label('Ubah peran')->visible(fn (User $record) => Gate::allows('assignRoles', $record))
                ->fillForm(fn (User $record) => ['roles' => $record->getRoleNames()->all()])
                ->schema([Select::make('roles')->label('Peran')->multiple()->required()->options(fn () => self::roleOptions())])
                ->action(fn (User $record, array $data) => app(UserRoleService::class)->replace(auth()->user(), $record, $data['roles'])),
            Action::make('access')->label('Kelola akses')->visible(fn (User $record) => Gate::allows('update', $record))
                ->fillForm(fn (User $record) => ['is_active' => $record->is_active])
                ->schema([
                    Toggle::make('is_active')->label('Akun aktif'),
                    TextInput::make('password')->label('Kata sandi baru (opsional)')->password()->minLength(12)->maxLength(72),
                ])->requiresConfirmation()
                ->action(function (User $record, array $data): void {
                    app(UserAccountService::class)->changeAccess(auth()->user(), $record, (bool) $data['is_active'], $data['password'] ?? null);
                    Notification::make()->success()->title('Akses pengguna diperbarui')->send();
                }),
        ])->emptyStateHeading('Belum ada pengguna');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListUsers::route('/')];
    }
}
