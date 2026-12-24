<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Enums\TriggerType;
use Illuminate\Validation\ValidationException;
use Override;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\Contracts\PropertyMorphableData;

/**
 * When an automation runs: at a time, on words or on a registered event.
 */
abstract class TriggerData extends JournalData implements PropertyMorphableData
{
    public function __construct(
        #[Sometimes]
        #[PropertyForMorph]
        public readonly TriggerType $type = TriggerType::Time,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @param  array{type: TriggerType|null}  $properties
     * @return class-string<self>
     */
    #[Override]
    public static function morph(array $properties): string
    {
        return match ($properties['type']) {
            TriggerType::Time => TimeTriggerData::class,
            TriggerType::Said => SaidTriggerData::class,
            TriggerType::Event => EventTriggerData::class,
            TriggerType::Check => CheckTriggerData::class,
            default => throw ValidationException::withMessages([
                'trigger.type' => __('automation.refused.trigger_type'),
            ]),
        };
    }

    /**
     * The time it waits for; none when it waits for words.
     *
     * @return Option<TimeTriggerData>
     */
    public function time(): Option
    {
        return None::create();
    }

    /**
     * The words it waits for; none when it waits for a time.
     *
     * @return Option<SaidTriggerData>
     */
    public function said(): Option
    {
        return None::create();
    }

    /**
     * The event it waits for, if any.
     *
     * @return Option<EventTriggerData>
     */
    public function event(): Option
    {
        return None::create();
    }

    /**
     * Whether it waits for a command to fail.
     */
    public function isCheck(): bool
    {
        return $this->type->is(TriggerType::Check);
    }

    /**
     * The inbox the trigger listens in when one was selected.
     *
     * @return Option<string>
     */
    public function sourceInbox(): Option
    {
        return None::create();
    }

    /**
     * The icon of what it waits for.
     *
     * @param  array<string, Icon>  $events  the icons of the installed events by their key
     * @return Icon
     */
    public function icon(array $events): Icon
    {
        return $this->type->icon();
    }

    /**
     * The trigger as the page of its automation says it, with everything that is set.
     *
     * @param  array<string, string>  $names  the names of the speakers by actor id
     * @param  array<string, string>  $events  the installed labels by event key
     * @return string
     */
    public function pageLabel(array $names, array $events): string
    {
        return $this->listLabel($names, $events);
    }

    /**
     * The trigger as a short label in the automation list.
     *
     * @param  array<string, string>  $names  the names of the speakers by actor id
     * @param  array<string, string>  $events  the installed labels by event key
     * @return string
     */
    abstract public function listLabel(array $names, array $events = []): string;

    /**
     * The command checked by the trigger; none for any other trigger.
     *
     * @return Option<CheckTriggerData>
     */
    public function check(): Option
    {
        return new None();
    }
}
