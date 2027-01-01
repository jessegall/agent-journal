<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The lines that change in one file of one agent, as the review shows them once the file is opened.
 */
#[TypeScript]
final class OpenedFileChangeData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $key,
        public readonly string $lines,
    ) {}
}
