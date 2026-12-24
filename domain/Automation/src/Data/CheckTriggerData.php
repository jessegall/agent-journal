<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\RecordReferenceText;
use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\TriggerType;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * A command that checks a folder on an interval, or only when requested.
 */
final class CheckTriggerData extends TriggerData
{
    /**
     * The minutes in an hour.
     */
    private const int HOUR = 60;

    /**
     * The minutes in a day.
     */
    private const int DAY = 1440;

    public function __construct(
        #[RecordReferenceText]
        public readonly string $target,
        #[Required]
        #[Max(4000)]
        #[Regex('/^[^\x00]*$/D')]
        public readonly string $command,
        #[Min(0)]
        #[Max(525600)]
        public readonly int $everyMinutes = 0,
        #[Max(600)]
        public readonly string $explanation = '',
    ) {
        parent::__construct(TriggerType::Check);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<self>
     */
    #[Override]
    public function check(): Option
    {
        return new Some($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listLabel(array $names, array $events = []): string
    {
        return match (true) {
            $this->everyMinutes === 0 => __('automation.check.by_hand'),
            $this->everyMinutes % self::DAY === 0 => trans_choice(
                'automation.check.every_days',
                intdiv($this->everyMinutes, self::DAY),
            ),
            $this->everyMinutes % self::HOUR === 0 => trans_choice(
                'automation.check.every_hours',
                intdiv($this->everyMinutes, self::HOUR),
            ),
            default => trans_choice('automation.check.every_minutes', $this->everyMinutes),
        };
    }

    /**
     * Where the command runs.
     */
    public function targetReference(): RecordReference
    {
        return RecordReference::fromText($this->target);
    }

    /**
     * The name of a check nobody named, with room for the translated words around its command.
     */
    public function defaultTitle(): string
    {
        $command = str($this->command)->squish()->limit(100)->toString();

        return __('automation.check.default_title', ['command' => $command]);
    }

    /**
     * Whether the same command still runs in the same folder.
     */
    public function hasSameCommand(self $other): bool
    {
        return $this->target === $other->target && $this->command === $other->command;
    }
}
