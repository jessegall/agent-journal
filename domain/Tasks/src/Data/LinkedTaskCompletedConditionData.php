<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Data\TriggerConditionData;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A task completed in a linked chat, or one record of those only.
 */
final class LinkedTaskCompletedConditionData extends TriggerConditionData
{
    public const string KEY = 'tasks.completed';

    /**
     * @param  Option<string>  $subject  the record it has to be about, as a reference; none for any
     */
    public function __construct(
        #[Max(100)]
        public readonly Option $subject = new None(),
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
        return new None();
    }

    /**
     * Whether what happened is about the record the condition names.
     */
    public function accepts(string $subject): bool
    {
        return $this->subject->getOrElse($subject) === $subject;
    }
}
