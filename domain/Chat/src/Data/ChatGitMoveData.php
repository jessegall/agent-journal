<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Enums\GitMoveType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Git command that brought a file into the folder, whose files stand together as one row.
 */
#[TypeScript]
final class ChatGitMoveData extends JournalData
{
    public function __construct(public readonly GitMoveType $type, public readonly string $call) {}
}
