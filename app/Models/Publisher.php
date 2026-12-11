<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publisher extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = ['name', 'email', 'website', 'phone', 'address'];

    public static function normalizeName(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (string $name) => $this->getConnection()->getDriverName() === 'pgsql'
            ? ['name' => trim($name)]
            : ['name' => trim($name), 'name_normalized' => self::normalizeName($name)]);
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
