<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Automation\Contracts\AskedInWords;
use Domain\Automation\Dto\SpokenText;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;

/**
 * Reads the automation somebody asks for in one sentence, such as "every friday at 16:00, notify me" or "when Ada says
 * done, tell me what is left".
 */
final readonly class SentenceReader
{
    /**
     * The words a sentence starts with that can ask for an automation.
     */
    public const array OPENINGS = ['every', 'when'];

    private const string WEEKLY = '/^every ([a-z]+) at ((?:[01]\d|2[0-3]):[0-5]\d),\s+(.+)$/iu';

    private const string SAID = '/^when (.+?) says ("[^"]+"|“[^”]+”|[^,"“”]+),\s+(.+)$/iu';

    /**
     * The names that stand for whoever says it.
     */
    private const array ANYONE = ['someone', 'anyone'];

    /**
     * A record or a secret in the text, which no automation copies.
     */
    private const string INSERTED = '/\[\[\w+:/u';

    public function __construct(
        private ActionRegistry $actions,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
    ) {}

    /**
     * The trigger and the action the sentence asks for in the chat, as a draft holds them; none for any other text.
     *
     * @param  string  $text
     * @param  RecordReference  $chat
     * @param  string  $timezone  the zone the times in the sentence are meant in
     * @return Option<array{trigger: array<string, mixed>, action: array<string, mixed>}>
     */
    public function fieldsOf(string $text, RecordReference $chat, string $timezone): Option
    {
        $sentence = trim($text);

        if (str_contains($sentence, "\n") || preg_match(self::INSERTED, $sentence) === 1) {
            return new None();
        }

        if (preg_match(self::WEEKLY, $sentence, $parts) === 1) {
            return $this->fieldsWith($this->weeklyTrigger($parts[1], $parts[2], $timezone), $parts[3]);
        }

        if (preg_match(self::SAID, $sentence, $parts) === 1) {
            return $this->fieldsWith($this->saidTrigger($parts[1], $parts[2], $chat), $parts[3]);
        }

        return new None();
    }

    /**
     * The trigger with the action the words ask for; none while one of the two is missing.
     *
     * @param  Option<array<string, mixed>>  $trigger
     * @param  string  $words
     * @return Option<array{trigger: array<string, mixed>, action: array<string, mixed>}>
     */
    private function fieldsWith(Option $trigger, string $words): Option
    {
        return $trigger->flatMap($this->triggerWithAction(?, $words));
    }

    /**
     * Every week on the day at the time, from the first one to come.
     *
     * @param  string  $day
     * @param  string  $time
     * @param  string  $timezone
     * @return Option<array<string, mixed>>
     */
    private function weeklyTrigger(string $day, string $time, string $timezone): Option
    {
        $weekday = array_search(mb_strtolower($day), array_map(mb_strtolower(...), self::weekdays()), true);

        if ($weekday === false) {
            return new None();
        }

        $now = CarbonImmutable::now($timezone);
        $first = $now->startOfWeek()->addDays($weekday)->setTimeFromTimeString($time);

        if ($first <= $now) {
            $first = $first->addWeek();
        }

        return new Some([
            'type' => TriggerType::Time->value,
            'localTime' => $first->format('Y-m-d\TH:i'),
            'timezone' => $timezone,
            'repeat' => [
                'type' => RepeatType::ChosenDays->value,
                'days' => [$weekday + 1],
            ],
        ]);
    }

    /**
     * The days of the week by their names, Monday first.
     *
     * @return list<string>
     */
    private static function weekdays(): array
    {
        return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    }

    /**
     * The words of the member of the chat with the name, or of anyone; none for a name that is not of exactly one.
     *
     * @param  string  $speaker
     * @param  string  $phrase
     * @param  RecordReference  $chat
     * @return Option<array<string, mixed>>
     */
    private function saidTrigger(string $speaker, string $phrase, RecordReference $chat): Option
    {
        $name = mb_strtolower(trim($speaker));

        $said = [
            'type' => TriggerType::Said->value,
            'phrase' => SpokenText::of($phrase)->withoutQuotes()->text,
        ];

        if (in_array($name, self::ANYONE, true)) {
            return new Some($said);
        }

        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($chat->id), new ActorIds());
        $names = array_map(mb_strtolower(...), $this->names->namesOf($memberIds));
        $speakerIds = array_keys($names, $name, true);

        return Option::when(count($speakerIds) === 1, static fn (): array => [
            ...$said,
            'actorId' => $speakerIds[0],
        ]);
    }

    /**
     * The action the words ask for, with what it gets from them.
     *
     * @param  string  $words
     * @return Option<array<string, mixed>>
     */
    private function actionFor(string $words): Option
    {
        foreach ($this->actions->all() as $key => $action) {
            if (! $action instanceof AskedInWords) {
                continue;
            }

            foreach ($action->inputFrom($words) as $input) {
                return new Some([
                    'key' => $key,
                    'input' => $input,
                ]);
            }
        }

        return new None();
    }

    /**
     * The known trigger with the action the words ask for, when they ask for one.
     *
     * @param  array<string, mixed>  $known
     * @param  string  $words
     * @return Option<array{trigger: array<string, mixed>, action: array<string, mixed>}>
     */
    private function triggerWithAction(array $known, string $words): Option
    {
        return $this->actionFor($words)->map(self::withTrigger(?, $known));
    }

    /**
     * The action beside the trigger.
     *
     * @param  array<string, mixed>  $action
     * @param  array<string, mixed>  $trigger
     * @return array{trigger: array<string, mixed>, action: array<string, mixed>}
     */
    private static function withTrigger(array $action, array $trigger): array
    {
        return [
            'trigger' => $trigger,
            'action' => $action,
        ];
    }
}
