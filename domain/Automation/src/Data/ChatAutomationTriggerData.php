<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Enums\TriggerType;
use Domain\Core\Agents\Models\Agent;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an automation of a chat waits for, as its form starts from it and its row says it.
 */
#[TypeScript]
final class ChatAutomationTriggerData extends JournalData
{
    /**
     * @param  TriggerType  $type
     * @param  Option<string>  $localTime  the time as its zone's clock shows it
     * @param  Option<string>  $timezone
     * @param  Option<string>  $phrase  the words that have to be said
     * @param  Option<string>  $actorId  the one who has to say them; none for anyone
     * @param  Option<string>  $line  the words as a row says them; none for a time, which the row shows itself
     * @param  Option<RepeatData>  $repeat  the schedule of a time trigger
     * @param  Option<string>  $eventKey
     * @param  Option<string>  $subject
     * @param  Option<string>  $command
     * @param  Option<string>  $target
     * @param  int  $everyMinutes
     * @param  Option<string>  $interval  how often a check runs, as a user reads it
     * @param  bool  $hasDefaultName
     * @param  string  $explanation  what the command of a check does, in plain words; blank when nobody said
     * @param  string  $shownCommand  the command with the name of each secret in place of its token
     * @param  list<string>  $secretNames  the secrets the command uses
     * @param  Option<string>  $targetName  the project the check runs in, or the agent it runs as
     * @param  bool  $runsAsAgent
     * @param  array<string, mixed>  $condition  what the event asks besides its key
     */
    public function __construct(
        public readonly TriggerType $type,
        public readonly Option $localTime = new None(),
        public readonly Option $timezone = new None(),
        public readonly Option $phrase = new None(),
        public readonly Option $actorId = new None(),
        public readonly Option $line = new None(),
        public readonly Option $repeat = new None(),
        public readonly Option $eventKey = new None(),
        public readonly Option $subject = new None(),
        public readonly Option $command = new None(),
        public readonly Option $target = new None(),
        public readonly int $everyMinutes = 0,
        public readonly Option $interval = new None(),
        public readonly bool $hasDefaultName = false,
        public readonly string $explanation = '',
        public readonly string $shownCommand = '',
        public readonly array $secretNames = [],
        public readonly Option $targetName = new None(),
        public readonly bool $runsAsAgent = false,
        #[RawData('the values of the condition of its event, as the form edits them')]
        public readonly array $condition = [],
    ) {}

    /**
     * The time it waits for.
     */
    public static function ofTime(TimeTriggerData $time): self
    {
        return new self(
            $time->type,
            new Some($time->localTime),
            new Some($time->timezone),
            repeat: new Some($time->repeat),
        );
    }

    /**
     * The words it waits for.
     *
     * @param  SaidTriggerData  $said
     * @param  array<string, string>  $names  the name of each actor by its id
     * @return self
     */
    public static function ofWords(SaidTriggerData $said, array $names): self
    {
        $line = $said->actorId
            ->map(static fn (string $id): string => __('automation.chat.said_by', [
                'name' => $names[$id],
                'phrase' => $said->phrase,
            ]))
            ->getOrCall(static fn (): string => __('automation.chat.said', ['phrase' => $said->phrase]));

        return new self($said->type, phrase: new Some($said->phrase), actorId: $said->actorId, line: new Some($line));
    }

    /**
     * The event it waits for and its saved condition.
     */
    public static function ofEvent(EventTriggerData $event, string $label): self
    {
        return new self(
            $event->type,
            line: new Some($label),
            eventKey: new Some($event->key),
            subject: $event->subject,
            condition: $event->condition,
        );
    }

    /**
     * What a check runs, where and how often, to read before it is approved.
     *
     * @param  CheckTriggerData  $check
     * @param  string  $title
     * @param  array<string, string>  $insertedNames  the name of each secret by its token
     * @param  Option<string>  $targetName
     * @return self
     */
    public static function ofCheck(
        CheckTriggerData $check,
        string $title,
        array $insertedNames,
        Option $targetName,
    ): self {
        $used = array_filter(
            $insertedNames,
            str_contains($check->command, ?),
            ARRAY_FILTER_USE_KEY,
        );

        return new self(
            $check->type,
            command: new Some($check->command),
            target: new Some($check->target),
            everyMinutes: $check->everyMinutes,
            interval: new Some(CheckTriggerData::intervalLabel($check->everyMinutes)),
            hasDefaultName: $check->defaultTitle() === $title,
            explanation: $check->explanation,
            shownCommand: strtr($check->command, $used),
            secretNames: array_values($used),
            targetName: $targetName,
            runsAsAgent: $check->targetReference()->isOf(Agent::class),
        );
    }
}
