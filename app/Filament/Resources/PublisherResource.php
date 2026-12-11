<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Exceptions\ApiProblem;
use App\Filament\Resources\PublisherResource\Pages;
use App\Models\Publisher;
use App\Services\PublisherService;
use Filament\Actions\{Action,EditAction};
use Filament\Forms\Components\{TextInput, Textarea};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class PublisherResource extends Resource
{
    protected static ?string $model = Publisher::class;
    protected static ?string $navigationLabel = 'Penerbit';
    protected static ?string $modelLabel = 'Penerbit';
    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->label('Nama')->required()->maxLength(255), TextInput::make('email')->email()->maxLength(255), TextInput::make('website')->url()->maxLength(2048), TextInput::make('phone')->label('Telepon')->maxLength(50), Textarea::make('address')->label('Alamat')->maxLength(1000)])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Nama')->searchable()->sortable(), TextColumn::make('email')->searchable(), ])
            ->recordActions([EditAction::make(), Action::make('remove')->label('Hapus')->color('danger')->requiresConfirmation()->visible(fn (Publisher $record) => Gate::allows('delete', $record))->action(function (Publisher $record, array $data) {
                try {
                    app(PublisherService::class)->delete(auth()->user(), $record);
                    Notification::make()->success()->title('Penerbit dihapus')->send();
                } catch (ApiProblem $e) {
                    Notification::make()->danger()->title($e->getMessage())->body(collect($e->details ?? [])->flatten()->filter(fn ($v) => is_scalar($v))->take(10)->implode(', '))->persistent()->send();
                }
            })])
            ->emptyStateHeading('Belum ada penerbit')->emptyStateDescription('Ubah pencarian atau tambahkan data jika Anda memiliki akses.');
    }
    public static function getPages(): array
    {
        return ['index' => Pages\ListPublishers::route('/'),'create' => Pages\CreatePublisher::route('/create'),'edit' => Pages\EditPublisher::route('/{record}/edit')];
    }
}
