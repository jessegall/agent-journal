<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Automation\Enums\TriggerType;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * An event in the automation's place, optionally for one record.
 */
final class EventTriggerData extends TriggerData
{
    /**
     * The most characters the key of an event has.
     */
    public const int KEY_LIMIT = 80;

    /**
     * The most characters the record of an event has.
     */
    public const int SUBJECT_LIMIT = 100;

    /**
     * @param  string  $key
     * @param  Option<string>  $subject
     * @param  Option<string>  $source
     */
    public function __construct(
        #[Max(self::KEY_LIMIT)]
        public readonly string $key,
        #[Max(self::SUBJECT_LIMIT)]
        public readonly Option $subject = new None(),
        #[Rule('ulid')]
        public readonly Option $source = new None(),
    ) {
        parent::__construct(TriggerType::Event);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function event(): Option
    {
        return new Some($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sourceInbox(): Option
    {
        return $this->source;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function icon(array $events): Icon
    {
        return $events[$this->key] ?? $this->type->icon();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listLabel(array $names, array $events = []): string
    {
        return $events[$this->key] ?? __('automation.page.event');
    }

    /**
     * Whether the saved condition accepts this subject.
     */
    public function accepts(string $subject): bool
    {
        return $this->subject->getOrElse($subject) === $subject;
    }
}
