<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository that waits for an answer, with the answers there are.
 */
#[TypeScript]
final class RequestedRepositoryLineData extends JournalData
{
    /**
     * @param  string  $repository  written owner/name
     * @param  string  $line  what the agents could do there, and as whom
     * @param  list<PageActionData>  $answers  the quiet ones first
     */
    public function __construct(
        public readonly string $repository,
        public readonly string $line,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $answers,
    ) {}
}
