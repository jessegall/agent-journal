<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\Option;
use App\Engine\Triggers\Attributes\ShortPhrases;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Enums\TriggerInputType;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The words or short phrases of which the title or brief of a given task has to hold one; none for every task.
 */
final class TaskGivenConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'task.given';

    /**
     * The most words one condition holds.
     */
    public const int MOST_WORDS = 64;

    /**
     * @param  list<string>  $words
     */
    public function __construct(
        #[ShortPhrases, Max(self::MOST_WORDS)]
        #[TriggerInput('core.triggers.fields.words', TriggerInputType::Words, hasPlurals: true, isList: true)]
        public readonly array $words = [],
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
        return Option::when($this->words !== [], implode(', ', $this->words));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('tasks.prompts.task_given_to_you');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        return array_map(static fn (string $word): TriggerChipData => new TriggerChipData($word), $this->words);
    }
}
