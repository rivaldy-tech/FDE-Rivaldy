<?php

declare(strict_types=1);

namespace App\Filament\Resources\PublisherResource\Pages;

use App\Filament\Resources\PublisherResource;
use App\Filament\Support\HandlesProblems;
use App\Http\Requests\PublisherRequest;
use App\Services\PublisherService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class CreatePublisher extends CreateRecord
{
    use HandlesProblems;
    protected static string $resource = PublisherResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        $rules = (new PublisherRequest())->rules();
        $data = Validator::make($data, $rules)->validate();
        return $this->perform(fn () => app(PublisherService::class)->save(auth()->user(), null, $data));
    }
}
