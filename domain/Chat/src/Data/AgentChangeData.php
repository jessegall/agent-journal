<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\AgentChangeState;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The line of a chat that says its agent goes on with another account, model or effort.
 */
#[TypeScript]
final class AgentChangeData extends JournalData
{
    /**
     * @param  string  $text  what changed, the largest change first, such as "Model · Opus 5.6 · High"
     * @param  AgentChangeState  $state
     * @param  Option<DriverMarkData>  $mark  the mark of the program the agent moves to; none when it stays on its own
     * @param  Option<string>  $label  the state in a word; none for one its sign says alone
     * @param  Option<PageActionData>  $action  what helps after a failure
     * @param  Option<CarbonImmutable>  $usedUpUntil  when the account before has usage again, which the page writes in
     *                                                the time of who reads it
     * @param  Option<string>  $reportedRecord  the record a child agent filed as its report, named for who reads the line
     * @param  Option<string>  $reporter  what that child agent is called
     */
    public function __construct(
        public readonly string $text,
        public readonly AgentChangeState $state,
        #[WithCast(OptionCast::class, DriverMarkData::class)]
        public readonly Option $mark = new None(),
        public readonly Option $label = new None(),
        #[WithCast(OptionCast::class, PageActionData::class)]
        public readonly Option $action = new None(),
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $usedUpUntil = new None(),
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $reportedRecord = new None(),
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $reporter = new None(),
    ) {}

    /**
     * The line with the name of its record in it, and what opens the record.
     *
     * @param  string  $text
     * @param  Option<PageActionData>  $action
     * @return self
     */
    public function naming(string $text, Option $action): self
    {
        return clone ($this, [
            'text' => $text,
            'action' => $action,
        ]);
    }

    /**
     * The change with its state in a word, and what helps.
     *
     * @param  Option<string>  $label
     * @param  Option<PageActionData>  $action
     * @return self
     */
    public function explainedBy(Option $label, Option $action): self
    {
        return clone ($this, [
            'label' => $label,
            'action' => $action,
        ]);
    }
}
