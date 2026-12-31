<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\SpokenWords;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\ConfiguresAction;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Finds what a draft still needs before it can run, each as the path of its field, such as trigger.phrase.
 */
#[Scoped]
final readonly class DraftGapFinder
{
    /**
     * An address that ends in .example, which no site can ever have, so it only shows what to fill in.
     */
    private const string EXAMPLE_ADDRESS = '~//[^/\s\'"]*\.example(?![\w.-])~i';

    public function __construct(
        private ActionRegistry $actions,
        private AutomationTriggers $triggers,
        private ServiceRegistry $services,
    ) {}

    /**
     * The fields that are still left to fill in, in the order the page shows them; none for a draft that is complete.
     * An integration that cannot be used yet is left as well.
     *
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $home
     * @return list<string>
     */
    public function in(DraftDefinition $definition, RecordReference $home): array
    {
        return [
            ...$this->triggerGaps($definition),
            ...$this->actionGaps($definition),
            ...$this->serviceGaps($definition, $home),
        ];
    }

    /**
     * Refuses a draft that is not complete, at each field that is left.
     *
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $home
     *
     * @throws ValidationException
     */
    public function assertNone(DraftDefinition $definition, RecordReference $home): void
    {
        $left = $this->in($definition, $home);

        if ($left !== []) {
            throw ValidationException::withMessages(array_fill_keys($left, __('automation.draft.fill_in')));
        }
    }

    /**
     * The names of the fields an action has: its own, or those of a text and the chat it goes to.
     *
     * @param  Option<Action>  $action
     * @return list<string>
     */
    public static function inputNames(Option $action = new None()): array
    {
        foreach ($action as $provider) {
            if ($provider instanceof ConfiguresAction) {
                return array_keys($provider->inputFields());
            }
        }

        $chatField = $action->flatMap(static fn (Action $provider): Option => $provider->chatField());

        return ['text', ...$chatField];
    }

    /**
     * What is left of when it runs.
     *
     * @param  DraftDefinition  $definition
     * @return list<string>
     */
    private function triggerGaps(DraftDefinition $definition): array
    {
        foreach ($definition->triggerType() as $type) {
            return match ($type) {
                TriggerType::Time => self::timeGaps($definition),
                TriggerType::Said => self::phraseGaps($definition),
                TriggerType::Event => $this->eventGaps($definition),
                TriggerType::Check => self::checkGaps($definition),
            };
        }

        return ['trigger.type'];
    }

    /**
     * What is left of a check: its folder and its command, also one that still names the address of an example.
     *
     * @param  DraftDefinition  $definition
     * @return list<string>
     */
    private static function checkGaps(DraftDefinition $definition): array
    {
        $left = self::emptyAmong($definition, ['trigger.target', 'trigger.command']);

        if (preg_match(self::EXAMPLE_ADDRESS, $definition->textOf('trigger.command')) === 1) {
            $left[] = 'trigger.command';
        }

        return $left;
    }

    /**
     * What is left of the words it waits for: a phrase with a word in it.
     *
     * @param  DraftDefinition  $definition
     * @return list<string>
     */
    private static function phraseGaps(DraftDefinition $definition): array
    {
        if (SpokenWords::of($definition->textOf('trigger.phrase'))->longest()->isDefined()) {
            return [];
        }

        return ['trigger.phrase'];
    }

    /**
     * What is left of the event it waits for: one an installed domain has.
     *
     * @param  DraftDefinition  $definition
     * @return list<string>
     */
    private function eventGaps(DraftDefinition $definition): array
    {
        $key = $definition->textOf('trigger.key');

        if (! in_array($key, $this->triggers->keys(), true)) {
            return ['trigger.key'];
        }

        if ($this->triggers->isWhole($key, data_get($definition->fields, 'trigger.condition', []))) {
            return [];
        }

        return ['trigger.condition'];
    }

    /**
     * What is left of a time: the time itself, its zone, its days, or a later one when it is over.
     *
     * @param  DraftDefinition  $definition
     * @return list<string>
     */
    private static function timeGaps(DraftDefinition $definition): array
    {
        $empty = self::emptyAmong($definition, ['trigger.localTime', 'trigger.timezone']);
        $days = data_get($definition->fields, 'trigger.repeat.days', []);

        if ($definition->textOf('trigger.repeat.type') === RepeatType::ChosenDays->value && $days === []) {
            $empty[] = 'trigger.repeat.days';
        }

        if ($empty !== []) {
            return $empty;
        }

        $timetable = new Timetable(TimeTriggerData::from($definition->trigger()));

        if ($timetable->firstAfter(Carbon::now())->isEmpty()) {
            return ['trigger.localTime'];
        }

        return [];
    }

    /**
     * Whether the draft can go no further without its user: nothing is left but to turn it on, or an integration cannot be
     * used yet.
     */
    public function waitsForUser(AutomationDraft $draft): bool
    {
        $definition = $draft->definition();
        $home = $draft->homeReference();

        return $this->in($definition, $home) === [] || $this->serviceGaps($definition, $home) !== [];
    }

    /**
     * What is left of what it does.
     *
     * @param  DraftDefinition  $definition
     * @return list<string>
     */
    private function actionGaps(DraftDefinition $definition): array
    {
        foreach ($definition->actionKey()->flatMap($this->actions->available(...)) as $action) {
            return self::emptyAmong($definition, self::neededFields($action));
        }

        return ['action.key'];
    }

    /**
     * The fields the action cannot do without.
     *
     * @param  Action  $action
     * @return list<string>
     */
    private static function neededFields(Action $action): array
    {
        $names = [];

        if ($action instanceof ConfiguresAction) {
            $names = array_keys(array_filter($action->inputFields()));
        }

        if ($action->describe()->needsText) {
            $names[] = 'text';
        }

        return array_map(static fn (string $name): string => "action.input.{$name}", $names);
    }

    /**
     * The integrations that cannot be used yet, such as for want of a sign-in.
     *
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $home
     * @return list<string>
     */
    private function serviceGaps(DraftDefinition $definition, RecordReference $home): array
    {
        $obstacles = $this->services->obstaclesOf($definition->services(), $home);

        return array_map(static fn (string $reference): string => "integrations.{$reference}", array_keys($obstacles));
    }

    /**
     * The fields among these that nothing is filled in for.
     *
     * @param  DraftDefinition  $definition
     * @param  list<string>  $fields
     * @return list<string>
     */
    private static function emptyAmong(DraftDefinition $definition, array $fields): array
    {
        $empty = array_filter($fields, static fn (string $field): bool => $definition->textOf($field) === '');

        return array_values($empty);
    }
}
