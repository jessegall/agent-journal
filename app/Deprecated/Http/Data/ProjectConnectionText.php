<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Data\ProjectConnectionChoice;
use App\Deprecated\Http\Data\ProjectConnectionDialogText;

/**
 * @deprecated
 */
#[TypeScript]
final class ProjectConnectionText extends Data
{
    /** @param list<string> $instructions */
    public function __construct(
        public readonly string $heading,
        public readonly string $question,
        public readonly string $connectingFolder,
        public readonly ProjectConnectionChoice $repository,
        public readonly ProjectConnectionChoice $folder,
        public readonly ProjectConnectionChoice $cli,
        public readonly array $instructions,
        public readonly ProjectConnectionDialogText $dialog,
    ) {}
}
