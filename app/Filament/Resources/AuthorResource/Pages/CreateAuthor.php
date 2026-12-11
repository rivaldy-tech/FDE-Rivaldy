<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuthorResource\Pages;

use App\Filament\Resources\AuthorResource;
use App\Filament\Support\HandlesProblems;
use App\Http\Requests\AuthorRequest;
use App\Services\AuthorService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class CreateAuthor extends CreateRecord
{
    use HandlesProblems;
    protected static string $resource = AuthorResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        $rules = (new AuthorRequest())->rules();
        $data = Validator::make($data, $rules)->validate();
        return $this->perform(fn () => app(AuthorService::class)->create(auth()->user(), $data, $data['photo'] ?? null)[0]);
    }
}
