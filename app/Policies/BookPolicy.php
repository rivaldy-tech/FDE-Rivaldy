<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BookPolicy extends CatalogPolicy
{
    protected const RESOURCE = 'Book';

    public function view(User $user, Model $record): bool
    {
        return parent::view($user, $record)
            && ($record->status === Book::PUBLISHED || $this->allows($user, 'ViewDraft'));
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $this->view($user, $record);
    }

    public function viewArchived(User $user): bool
    {
        return $this->allows($user, 'Restore');
    }

    public function restore(User $user, Book $book): bool
    {
        return $this->allows($user, 'Restore');
    }
}
