<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Author extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const PRIMARY = 'author';

    public const COAUTHOR = 'co-author';

    protected $fillable = ['name', 'email', 'role', 'bio', 'birth_date', 'phone', 'website', 'address', 'nationality', 'photo_path'];

    protected $attributes = ['role' => self::PRIMARY];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'books_count' => 'integer'];
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $email) => $this->getConnection()->getDriverName() === 'pgsql'
            ? ['email' => User::normalizeEmail($email)]
            : ['email' => User::normalizeEmail($email), 'email_normalized' => User::normalizeEmail($email)]);
    }

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'book_authors')->withPivot('role', 'position')->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookAuthor::class);
    }
}
