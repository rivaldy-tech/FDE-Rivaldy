<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\ProfileService;
use Filament\Forms\Components\{FileUpload,TextInput,Textarea,Toggle};
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class Profile extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';
    protected static ?string $navigationLabel = 'Profil saya';
    protected string $view = 'filament.pages.profile';
    public ?array $data = [];
    public function mount(): void
    {
        Gate::authorize('editProfile', auth()->user());
        $this->form->fill(auth()->user()->only(['name','email','bio']));
    }
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(255),
            Textarea::make('bio')->maxLength(500),
            FileUpload::make('avatar')->label('Avatar baru')->image()->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(2048)->rules(['dimensions:min_width=150,min_height=150'])->storeFiles(false),
            Toggle::make('remove_avatar')->label('Hapus avatar saat ini')->default(false),
        ])->statePath('data');
    }
    public function save(): void
    {
        $data = $this->form->getState();
        $data['email'] = User::normalizeEmail($data['email']);
        \Illuminate\Support\Facades\Validator::make($data, ['email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email_normalized')->ignore(auth()->id())]])->validate();
        if (($data['avatar'] ?? null) && ($data['remove_avatar'] ?? false)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['data.avatar' => 'Pilih avatar baru atau hapus avatar, bukan keduanya.']);
        }
        $user = auth()->user();
        app(ProfileService::class)->save($user, $user, $data, $data['avatar'] ?? null, (bool) ($data['remove_avatar'] ?? false));
        $this->form->fill(auth()->user()->fresh()->only(['name','email','bio']));
        Notification::make()->success()->title('Profil disimpan')->send();
    }
}
