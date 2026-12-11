<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Books\Isbn13;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    protected $fillable = ['title', 'isbn', 'isbn_normalized', 'publisher_id', 'status', 'price', 'pages', 'publication_date', 'description', 'cover_path'];

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'pages' => 'integer', 'publication_date' => 'date'];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'book_authors')
            ->withPivot('role', 'position')->withTimestamps()->orderByPivot('position');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookAuthor::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(BookAudit::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(! $user->can('ViewDraft:Book'), fn (Builder $books) => $books->where('books.status', self::PUBLISHED));
    }

    public function scopeWithCatalog(Builder $query): Builder
    {
        return $query->with(['publisher', 'authors'])->withMax('audits as latest_audit_id', 'id');
    }

    public function version(): string
    {
        return hash('sha256', $this->getRawOriginal('updated_at').'|'.$this->latest_audit_id);
    }

    public static function normalizeIsbn(string $isbn): string
    {
        return Isbn13::normalize($isbn);
    }

    public static function validIsbn(string $isbn): bool
    {
        return Isbn13::isValid($isbn);
    }
}
