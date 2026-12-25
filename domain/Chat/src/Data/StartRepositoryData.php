<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The repository a new chat opens for its agents when it starts in the project, and whether it does unless a user says
 * otherwise.
 */
#[TypeScript]
final class StartRepositoryData extends JournalData
{
    /**
     * @param  string  $project  the project by the value of its choice
     * @param  string  $name
     * @param  bool  $isOpened
     */
    public function __construct(
        public readonly string $project,
        public readonly string $name,
        public readonly bool $isOpened,
    ) {}
}
