<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository the user of an account answered for, with that answer in a word.
 */
#[TypeScript]
final class AnsweredRepositoryData extends JournalData
{
    /**
     * @param  string  $repository  written owner/name
     * @param  string  $answer
     */
    public function __construct(
        public readonly string $repository,
        public readonly string $answer,
    ) {}
}
