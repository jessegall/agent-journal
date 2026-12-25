<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository the user of an account decided about, with that decision in a word.
 */
#[TypeScript]
final class DecidedRepositoryData extends JournalData
{
    /**
     * @param  string  $repository  written owner/name
     * @param  string  $decision
     */
    public function __construct(
        public readonly string $repository,
        public readonly string $decision,
    ) {}

    /**
     * The repository with what was decided for it.
     */
    public static function fromRequestedRepositoryData(RequestedRepositoryData $requested): self
    {
        return new self($requested->repository, $requested->answer->label());
    }
}
