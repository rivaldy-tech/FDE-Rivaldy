<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PublicImages
{
    public function write(?UploadedFile $image, string $directory, Closure $operation): mixed
    {
        $path = $image?->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException('Image storage failed.');
        }

        try {
            return DB::transaction(fn () => $operation($path), 3);
        } catch (Throwable $exception) {
            $this->delete($path);
            throw $exception;
        }
    }

    public function forgetAfterCommit(?string $path): void
    {
        if ($path) {
            DB::afterCommit(fn () => $this->delete($path));
        }
    }

    private function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            if (Storage::disk('public')->delete($path)) {
                return;
            }
        } catch (Throwable) {
            // The database transaction is already committed during deferred cleanup.
        }

        Log::warning('catalog.image_cleanup_failed', ['directory' => dirname($path)]);
    }
}
