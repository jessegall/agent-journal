<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Illuminate\Support\Carbon;

/**
 * When an example runs. A time has no time zone: that is the one of who starts it.
 */
final class ExampleTrigger extends JournalDto
{
    /**
     * @param  TriggerType  $type
     * @param  array<string, mixed>  $fields  what the form of the automation is filled in with
     */
    private function __construct(
        public readonly TriggerType $type,
        #[KeyedByName('the name of each field of the automation form')]
        private readonly array $fields,
    ) {}

    /**
     * At the time, on the days it repeats on.
     */
    public static function dailyAt(string $time, RepeatType $repeat): self
    {
        return self::repeatedFrom(Carbon::now(), $time, ['type' => $repeat->value]);
    }

    /**
     * At the time, on one day of each week.
     */
    public static function weeklyOn(int $day, string $time): self
    {
        return self::repeatedFrom(Carbon::now(), $time, [
            'type' => RepeatType::ChosenDays->value,
            'days' => [$day],
        ]);
    }

    /**
     * At the time, on the first day of each month.
     */
    public static function monthlyAt(string $time): self
    {
        $first = Carbon::now()->startOfMonth()->addMonth();

        return self::repeatedFrom($first, $time, ['type' => RepeatType::EveryMonth->value]);
    }

    /**
     * Once the event happens.
     */
    public static function onEvent(string $key): self
    {
        return new self(TriggerType::Event, ['key' => $key]);
    }

    /**
     * Once somebody writes the phrase in the chat.
     */
    public static function onPhrase(string $phrase): self
    {
        return new self(TriggerType::Said, ['phrase' => $phrase]);
    }

    /**
     * Once the command fails, tried every so many minutes.
     */
    public static function whenFails(string $command, int $minutes, string $explanation): self
    {
        return new self(TriggerType::Check, [
            'command' => $command,
            'everyMinutes' => $minutes,
            'explanation' => $explanation,
        ]);
    }

    /**
     * What the form of the automation is filled in with.
     *
     * @return array<string, mixed>
     */
    public function formFields(): array
    {
        return [
            'type' => $this->type->value,
            ...$this->fields,
        ];
    }

    /**
     * The icon of what it waits for: that of its event, or of its type.
     *
     * @param  array<string, Icon>  $eventIcons  the icon of each event, by its key
     * @return Icon
     */
    public function iconAmong(array $eventIcons): Icon
    {
        return $this->eventKey()
            ->flatMap(Option::fromArraysValue($eventIcons, ?))
            ->getOrElse($this->type->icon());
    }

    /**
     * Whether it tries a command again and again.
     */
    public function isCheck(): bool
    {
        return $this->type->is(TriggerType::Check);
    }

    /**
     * The event it waits for; none when it waits for something else.
     *
     * @return Option<string>
     */
    public function eventKey(): Option
    {
        return Option::fromArraysValue($this->fields, 'key');
    }

    /**
     * At the time from that day on, as often as it repeats.
     *
     * @param  Carbon  $day
     * @param  string  $time
     * @param  array<string, mixed>  $repeat
     * @return self
     */
    private static function repeatedFrom(Carbon $day, string $time, array $repeat): self
    {
        return new self(TriggerType::Time, [
            'localTime' => "{$day->toDateString()}T{$time}",
            'repeat' => $repeat,
        ]);
    }
}
