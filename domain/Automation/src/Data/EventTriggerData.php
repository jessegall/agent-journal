<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Enums\TriggerType;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/** An event in the automation's place, optionally for one record. */
final class EventTriggerData extends TriggerData
{
    /** @param Option<string> $subject */
    public function __construct(
        #[Max(80)]
        public readonly string $key,
        #[Max(100)]
        public readonly Option $subject = new None(),
    ) {
        parent::__construct(TriggerType::Event);
    }

    #[Override]
    public function event(): Option
    {
        return new Some($this);
    }

    /** Whether the saved condition accepts this subject. */
    public function accepts(string $subject): bool
    {
        return $this->subject->getOrElse($subject) === $subject;
    }
}
