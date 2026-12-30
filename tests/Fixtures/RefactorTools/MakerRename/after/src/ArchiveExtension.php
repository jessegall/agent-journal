<?php

declare(strict_types=1);

namespace Acme\Archive;

use Acme\Archive\Shelves\ShelvesDomain;

final class ArchiveExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class];
    }
}
