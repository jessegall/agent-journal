<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\CallOutcome;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A call an agent made of an action, as a line of a list.
 */
#[TypeScript]
final class IntegrationCallLineData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $action
     * @param  string  $caller  the agent, and the chat it worked in
     * @param  CallOutcome  $outcome
     * @param  string  $outcomeLabel
     * @param  string  $at
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $action,
        public readonly string $caller,
        public readonly CallOutcome $outcome,
        public readonly string $outcomeLabel,
        public readonly string $at,
    ) {}
}
