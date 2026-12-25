<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Commands;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Tests\Fixtures\ToolPolicies\Models\Note;
use Tests\Fixtures\ToolPolicies\Models\Sheet;

final readonly class CreateSheetCommand
{
    public function __construct(
        #[Target(Note::class)]
        public string $noteId,
        #[Child(Sheet::class)]
        public string $previousSheetId,
    ) {}
}
