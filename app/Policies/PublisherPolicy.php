<?php

declare(strict_types=1);

namespace App\Policies;

class PublisherPolicy extends CatalogPolicy
{
    protected const RESOURCE = 'Publisher';
}
