<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\ProfileService;
use Filament\Actions\Action;
use Filament\Forms\Components\{FileUpload, TextInput, Textarea, Toggle};
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class ModerateProfiles extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationLabel = 'Moderasi profil';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected string $view = 'filament.pages.moderate-profiles';

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->is_active && auth()->user()?->can('Moderate:Profile'));
    }

    public function table(Table $table): Table
    {
        return $table->query(User::query()->whereKeyNot(auth()->id())->orderBy('name'))
            ->columns([TextColumn::make('name')->label('Nama')->searchable(), TextColumn::make('email')->searchable()])
            ->recordActions([
                Action::make('moderate')->label('Moderasi profil')
                    ->visible(fn (User $record) => Gate::allows('editProfile', $record))
                    ->modalHeading('Moderasi profil pengguna')
                    ->modalDescription('Anda sedang mengubah profil pengguna lain. Semua perubahan dicatat dalam audit.')
                    ->fillForm(fn (User $record) => $record->only(['name', 'email', 'bio']))
                    ->schema([
                        TextInput::make('name')->label('Nama')->required()->maxLength(255),
                        TextInput::make('email')->email()->required()->maxLength(255),
                        Textarea::make('bio')->maxLength(500),
                        FileUpload::make('avatar')->label('Avatar baru')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)->rules(['dimensions:min_width=150,min_height=150'])->storeFiles(false),
                        Toggle::make('remove_avatar')->label('Hapus avatar saat ini')->default(false),
                    ])
                    ->action(function (User $record, array $data): void {
                        Gate::authorize('editProfile', $record);
                        app(ProfileService::class)->save(auth()->user(), $record, $data, $data['avatar'] ?? null, (bool) ($data['remove_avatar'] ?? false));
                        Notification::make()->success()->title('Profil disimpan dan diaudit')->send();
                    }),
            ])->emptyStateHeading('Tidak ada profil pengguna lain');
    }
}
