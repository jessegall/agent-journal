<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Commands;

use App\Engine\Bus\Attributes\Target;
use Tests\Fixtures\ToolPolicies\Models\Folder;

final readonly class MoveFolderCommand
{
    public function __construct(
        #[Target(Folder::class)]
        public string $folderId,
    ) {}
}
