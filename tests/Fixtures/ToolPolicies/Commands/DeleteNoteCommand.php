<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Commands;

use App\Engine\Bus\Attributes\Target;
use Tests\Fixtures\ToolPolicies\Models\Note;

final readonly class DeleteNoteCommand
{
    public function __construct(
        #[Target(Note::class)]
        public string $noteId,
    ) {}
}
