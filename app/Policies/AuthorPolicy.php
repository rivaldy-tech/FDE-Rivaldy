<?php

declare(strict_types=1);

namespace App\Policies;

class AuthorPolicy extends CatalogPolicy
{
    protected const RESOURCE = 'Author';
}
