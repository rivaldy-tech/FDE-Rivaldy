<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Exceptions\ApiProblem;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

trait HandlesProblems
{
    protected function perform(callable $operation): mixed
    {
        try {
            return $operation();
        } catch (ApiProblem $e) {
            $details = collect($e->details ?? [])->flatten()->filter(fn ($v) => is_scalar($v))->take(10)->implode(', ');
            Notification::make()->danger()->title($e->getMessage())->body($details)->persistent()->send();
            throw ValidationException::withMessages(['data' => $e->getMessage()]);
        }
    }
}
