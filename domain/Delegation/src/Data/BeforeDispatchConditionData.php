<?php

declare(strict_types=1);

namespace Domain\Delegation\Data;

use App\Engine\Options\Some;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Enums\TriggerInputType;
use App\Engine\Triggers\JournalToolWords;
use Domain\Delegation\Triggers\DispatchToolChoices;
use Override;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The way of starting work with another agent that is held back, or every way.
 */
final class BeforeDispatchConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'dispatch.before';

    /**
     * @param  Option<string>  $tool  the name of one tool that starts an agent; none for every one
     */
    public function __construct(
        #[Regex('/\A[a-z_]+\z/')]
        #[TriggerInput('delegation.triggers.fields.tool', TriggerInputType::Choice, choices: new Some(DispatchToolChoices::class))]
        public readonly Option $tool = new None(),
    ) {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return $this->tool;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('delegation.prompts.before_dispatch');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        return $this->tool
            ->map(static fn (string $tool): array => [new TriggerChipData(JournalToolWords::of($tool))])
            ->getOrElse([]);
    }
}
