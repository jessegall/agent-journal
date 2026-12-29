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
     * The most characters a command has.
     */
    public const int COMMAND_LIMIT = 4_000;

    /**
     * The most minutes between two checks: a year.
     */
    public const int MINUTES_LIMIT = 525_600;

    /**
     * The most characters the explanation of a command has.
     */
    public const int EXPLANATION_LIMIT = 600;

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
        #[Required, Max(self::COMMAND_LIMIT), Regex('/^[^\x00]*$/D')]
        public readonly string $command,
        #[Min(0), Max(self::MINUTES_LIMIT)]
        public readonly int $everyMinutes = 0,
        #[Max(self::EXPLANATION_LIMIT)]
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
        return __('automation.check.listed', ['interval' => self::intervalLabel($this->everyMinutes)]);
    }

    /**
     * How often a command that runs every so many minutes does so, as a user reads it.
     */
    public static function intervalLabel(int $minutes): string
    {
        return match (true) {
            $minutes === 0 => __('automation.frontend.check.hand'),
            $minutes % self::DAY === 0 => trans_choice('automation.frontend.repeat.every_days', intdiv($minutes, self::DAY)),
            $minutes % self::HOUR === 0 => trans_choice('automation.frontend.repeat.every_hours', intdiv($minutes, self::HOUR)),
            default => trans_choice('automation.frontend.repeat.every_minutes', $minutes),
        };
    }

    /**
     * The first letter of the command a reader cannot see as it is, as its code point; a line end and a tab are none.
     *
     * @return Option<string>
     */
    public function hiddenCharacter(): Option
    {
        $hidden = str($this->command)->match('/(?![\n\t]|\r\n)[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u')->toString();

        return Option::fromValue($hidden)->map(static fn (string $found): string => sprintf('U+%04X', mb_ord($found)));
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
     * Whether it runs the command in the folder of the record, given as text.
     */
    public function runs(string $target, string $command): bool
    {
        return $this->target === $target && $this->command === $command;
    }
}
