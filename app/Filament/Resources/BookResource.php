<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Exceptions\ApiProblem;
use App\Filament\Resources\BookResource\Pages;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Queries\BookAuthorCriteria;
use App\Services\BookService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\{DatePicker, FileUpload, Hidden, Repeater, Select, TextInput, Textarea, Toggle};
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\{Filter, SelectFilter};
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationLabel = 'Buku';
    protected static ?string $modelLabel = 'buku';
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Judul')->required()->maxLength(255),
            TextInput::make('isbn')->label('ISBN-13')->maxLength(32)->helperText('Wajib untuk buku terbit.'),
            Select::make('publisher_id')->label('Penerbit')->options(fn () => Publisher::orderBy('name')->pluck('name', 'id'))->searchable()->required(),
            Select::make('primary_author_id')->label('Penulis utama')->options(fn () => Author::where('role', Author::PRIMARY)->orderBy('name')->pluck('name', 'id'))->searchable()->required(),
            Select::make('co_author_ids')->label('Co-author')->multiple()->options(fn () => Author::where('role', Author::COAUTHOR)->orderBy('name')->pluck('name', 'id'))->searchable()->maxItems(3),
            Select::make('status')->options(['draft' => 'Draft','published' => 'Terbit'])->default('draft')->required()->disabled(fn () => ! auth()->user()->can('Publish:Book'))->dehydrated(),
            TextInput::make('price')->label('Harga')->numeric()->minValue(0)->maxValue(9999999999.99)->rules(['decimal:0,2']),
            TextInput::make('pages')->label('Halaman')->integer()->minValue(1)->maxValue(10000),
            DatePicker::make('publication_date')->label('Tanggal terbit')->maxDate(now()->addYears(5)),
            Textarea::make('description')->label('Deskripsi')->maxLength(5000)->columnSpanFull(),
            FileUpload::make('cover')->label('Sampul baru')->image()->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(2048)->rules(['dimensions:min_width=300,min_height=400'])->storeFiles(false),
            Toggle::make('remove_cover')->label('Hapus sampul saat ini')->default(false),
            Hidden::make('version'),
        ])->columns(2);
    }
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            ImageEntry::make('cover_path')->label('Sampul')->disk('public'), TextEntry::make('title')->label('Judul'), TextEntry::make('isbn')->label('ISBN')->placeholder('—'),
            TextEntry::make('publisher.name')->label('Penerbit'), TextEntry::make('authors.name')->label('Penulis')->badge(),
            TextEntry::make('status')->badge(), TextEntry::make('price')->label('Harga')->placeholder('—'),
            TextEntry::make('pages')->label('Halaman')->placeholder('—'), TextEntry::make('publication_date')->label('Tanggal terbit')->date()->placeholder('—'),
            TextEntry::make('description')->label('Deskripsi')->placeholder('—')->columnSpanFull(),
        ])->columns(2);
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->withCatalog();
        if (Gate::allows('viewArchived', Book::class)) {
            $query->withTrashed();
        }
        return $query->visibleTo(auth()->user());
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label('Judul')->searchable()->sortable(),
            TextColumn::make('isbn')->label('ISBN')->searchable(),
            TextColumn::make('isbn_normalized')->label('ISBN normalisasi')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('publisher.name')->label('Penerbit')->searchable(),
            TextColumn::make('authors.name')->label('Penulis')->badge()->searchable(),
            TextColumn::make('status')->badge(),
            TextColumn::make('price')->label('Harga')->numeric(decimalPlaces: 2),
            TextColumn::make('deleted_at')->label('Diarsipkan')->dateTime()->placeholder('Aktif'),
        ])->filters([
            SelectFilter::make('status')->options(['draft' => 'Draft','published' => 'Terbit']),
            SelectFilter::make('publisher_id')->label('Penerbit')->options(fn () => Publisher::orderBy('name')->pluck('name', 'id'))->multiple()->searchable(),
            Filter::make('authors')->label('Kriteria penulis')->form([
                Repeater::make('criteria')->label('Semua kriteria harus cocok')->schema([
                    Select::make('id')->label('Penulis')->options(fn () => Author::orderBy('name')->pluck('name', 'id'))->searchable()->required(),
                    Select::make('mode')->label('Posisi')->options(['any' => 'Semua posisi', 'primary' => 'Penulis utama', 'coauthor' => 'Co-author'])->default('any')->required(),
                ])->defaultItems(0)->maxItems(10)->addActionLabel('Tambah kriteria penulis'),
            ])->query(fn (Builder $query, array $data) => BookAuthorCriteria::apply($query, $data['criteria'] ?? []))
                ->indicateUsing(fn (array $data): ?string => count($data['criteria'] ?? []) ? 'Kriteria penulis: '.count($data['criteria']) : null),
            Filter::make('price')->form([TextInput::make('min')->label('Harga minimum')->numeric()->minValue(0),TextInput::make('max')->label('Harga maksimum')->numeric()->minValue(0)])->query(fn (Builder $query, array $data) => $query->when(filled($data['min'] ?? null), fn ($q) => $q->where('price', '>=', $data['min']))->when(filled($data['max'] ?? null), fn ($q) => $q->where('price', '<=', $data['max']))),
            SelectFilter::make('archive')->label('Arsip')->options(['active' => 'Aktif','archived' => 'Arsip'])->default('active')->visible(fn () => Gate::allows('viewArchived', Book::class))->query(fn (Builder $query, array $data) => ($data['value'] ?? 'active') === 'archived' ? $query->whereNotNull('books.deleted_at') : $query->whereNull('books.deleted_at')),
        ])->recordActions([
            ViewAction::make()->visible(fn (Book $record) => ! $record->trashed() && Gate::allows('view', $record)),
            EditAction::make()->visible(fn (Book $record) => ! $record->trashed() && Gate::allows('update', $record)),
            Action::make('archive')->label('Arsipkan')->requiresConfirmation()->color('danger')->visible(fn (Book $record) => ! $record->trashed() && Gate::allows('delete', $record))->action(function (Book $record) {
                app(BookService::class)->archive(auth()->user(), $record);
                Notification::make()->success()->title('Buku diarsipkan')->send();
            }),
            Action::make('restore')->label('Pulihkan')->requiresConfirmation()->visible(fn (Book $record) => $record->trashed() && Gate::allows('restore', $record))->schema([
                Select::make('primary_author_id')->label('Penulis utama pengganti (opsional)')->options(fn () => Author::where('role', Author::PRIMARY)->orderBy('name')->pluck('name', 'id'))->searchable(),
                Toggle::make('replace_coauthors')->label('Ganti daftar co-author lama')->helperText('Aktifkan dan biarkan daftar kosong untuk menghapus semua co-author.'),
                Select::make('co_author_ids')->label('Daftar co-author pengganti')->multiple()->options(fn () => Author::where('role', Author::COAUTHOR)->orderBy('name')->pluck('name', 'id'))->maxItems(3),
            ])->action(function (Book $record, array $data) {
                try {
                    $replacement = [];
                    if (! empty($data['primary_author_id'])) {
                        $replacement['primary_author_id'] = $data['primary_author_id'];
                    }
                    if (! empty($data['replace_coauthors'])) {
                        $replacement['co_author_ids'] = $data['co_author_ids'] ?? [];
                    }
                    app(BookService::class)->restore(auth()->user(), $record->id, $replacement);
                    Notification::make()->success()->title('Buku dipulihkan')->send();
                } catch (ApiProblem $e) {
                    Notification::make()->danger()->title($e->getMessage())->persistent()->send();
                }
            }),
        ])->emptyStateHeading('Belum ada buku yang cocok')->emptyStateDescription('Ubah pencarian atau filter, atau tambahkan buku jika Anda memiliki akses.');
    }
    public static function getPages(): array
    {
        return ['index' => Pages\ListBooks::route('/'),'create' => Pages\CreateBook::route('/create'),'edit' => Pages\EditBook::route('/{record}/edit'),'view' => Pages\ViewBook::route('/{record}')];
    }
}
