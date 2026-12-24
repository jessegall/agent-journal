<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Attribute;

/**
 * Lets a page run the command by its name, for who has the access, and says where the user is once it is done; a command
 * without it is not found there.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PageCommand
{
    public function __construct(
        public PageAccess $access = PageAccess::Records,
        public PageOutcome $outcome = PageOutcome::SamePage,
    ) {}
}
