<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Exceptions\ApiProblem;
use App\Filament\Resources\AuthorResource\Pages;
use App\Models\Author;
use App\Services\AuthorService;
use Filament\Actions\{Action,EditAction};
use Filament\Forms\Components\{DatePicker, FileUpload, Select, TextInput, Textarea, Toggle};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;
    protected static ?string $navigationLabel = 'Penulis';
    protected static ?string $modelLabel = 'Penulis';
    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->label('Nama')->required()->minLength(2)->maxLength(120), TextInput::make('email')->email()->required()->maxLength(255), Select::make('role')->label('Peran')->options(['author' => 'Penulis utama','co-author' => 'Co-author'])->required()->default('author'), Textarea::make('bio')->maxLength(2000), DatePicker::make('birth_date')->label('Tanggal lahir')->maxDate(now()), TextInput::make('phone')->label('Telepon')->maxLength(30), TextInput::make('website')->url()->maxLength(2048), TextInput::make('nationality')->label('Kewarganegaraan')->minLength(2)->maxLength(100), Textarea::make('address')->label('Alamat')->maxLength(500), View::make('filament.authors.current-photo')->visible(fn (?Author $record): bool => filled($record?->photo_path))->columnSpanFull(), FileUpload::make('photo')->label('Foto baru')->image()->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(5120)->storeFiles(false), Toggle::make('remove_photo')->label('Hapus foto'), Toggle::make('acknowledge_impact')->label('Saya menyetujui pelepasan tautan buku yang terdampak perubahan peran')
            ->helperText(function (?Author $record): string {
                if (! $record) {
                    return 'Tidak ada tautan buku untuk penulis baru.';
                }
                $links = $record->assignments()->with('book')->get()->filter(fn ($link) => $link->book !== null);
                return $links->isEmpty() ? 'Tidak ada buku aktif yang terhubung.' : 'Buku aktif yang mungkin terdampak: '.$links->map(fn ($link) => $link->book->title.' ('.$link->role.')')->implode(', ');
            })])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([ImageColumn::make('photo_path')->label('Foto')->disk('public')->circular(), TextColumn::make('name')->label('Nama')->searchable()->sortable(), TextColumn::make('email')->searchable(), TextColumn::make('role')->label('Peran')->badge(),])
            ->filters([SelectFilter::make('role')->label('Peran')->placeholder('Semua peran')->options([Author::PRIMARY => 'Penulis utama', Author::COAUTHOR => 'Co-author'])])
            ->recordActions([EditAction::make(), Action::make('remove')->label('Hapus')->color('danger')->requiresConfirmation()->schema([Toggle::make('detach')->label('Setujui pelepasan semua tautan co-author')->default(false)])->visible(fn (Author $record) => Gate::allows('delete', $record))->action(function (Author $record, array $data) {
                try {
                    app(AuthorService::class)->delete(auth()->user(), $record, true, (bool) ($data['detach'] ?? false));
                    Notification::make()->success()->title('Penulis dihapus')->send();
                } catch (ApiProblem $e) {
                    Notification::make()->danger()->title($e->getMessage())->body(collect($e->details ?? [])->flatten()->filter(fn ($v) => is_scalar($v))->take(10)->implode(', '))->persistent()->send();
                }
            })])
            ->emptyStateHeading('Belum ada penulis')->emptyStateDescription('Ubah pencarian atau tambahkan data jika Anda memiliki akses.');
    }
    public static function getPages(): array
    {
        return ['index' => Pages\ListAuthors::route('/'),'create' => Pages\CreateAuthor::route('/create'),'edit' => Pages\EditAuthor::route('/{record}/edit')];
    }
}
