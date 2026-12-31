<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\DraftReceiptData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\NextTimeData;
use Domain\Automation\Data\NextTimesData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Resources\AutomationDraftResource;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ObjectType;

/**
 * The fields a tool fills in on a draft, none of which it has to give.
 */
final readonly class DraftToolSchema
{
    /**
     * The arguments that are fields of the draft.
     */
    public const array NAMES = ['title', 'limit', 'trigger', 'action', 'integrations'];

    public function __construct(private ActionRegistry $actions, private DraftGapFinder $gaps) {}

    /**
     * Every field of a draft, in the names of the definition of an automation.
     *
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->nullable()->description(__('automation.mcp.draft_title')),
            'trigger' => $this->trigger($schema)->description(__('automation.mcp.draft_trigger')),
            'limit' => $schema->string()->enum(Limit::class)->nullable(),
            'action' => $schema->object([
                'key' => $schema->string()->enum(array_keys($this->actions->offered()))->nullable(),
                'input' => $schema->object()->description($this->inputs()),
            ])->withoutAdditionalProperties(),
            'integrations' => $schema->object()->description(__('automation.mcp.integrations')),
        ];
    }

    /**
     * What a tool answers about a draft it made or changed: its id, its version, what is left of it and, for a time that
     * is whole, when it comes next. An agent sees a wrong first day there.
     *
     * @param  AutomationDraftResource  $draft
     * @return DraftReceiptData
     */
    public function receiptOf(AutomationDraftResource $draft): DraftReceiptData
    {
        $definition = new DraftDefinition($draft->fields);
        $gaps = $this->gaps->in($definition, RecordReference::fromText($draft->place));

        return DraftReceiptData::from([
            'id' => $draft->id,
            'version' => $draft->version,
            'left' => $gaps,
            'upcomingTriggerTimes' => self::upcomingTimesOf($definition, $gaps),
        ]);
    }

    /**
     * The next times of a draft that waits for a time; none while something of that time is left.
     *
     * @param  DraftDefinition  $definition
     * @param  list<string>  $gaps
     * @return list<NextTimeData>
     */
    private static function upcomingTimesOf(DraftDefinition $definition, array $gaps): array
    {
        $isTimeLeft = array_any($gaps, static fn (string $gap): bool => str_starts_with($gap, 'trigger.'));

        if ($isTimeLeft || ! $definition->waitsFor(TriggerType::Time)) {
            return [];
        }

        return NextTimesData::ofTrigger(TimeTriggerData::from($definition->trigger()))->times;
    }

    /**
     * Every field a trigger can have, whatever its type.
     */
    private function trigger(JsonSchema $schema): ObjectType
    {
        return $schema->object([
            'type' => $schema->string()->enum(TriggerType::class)->nullable(),
            'localTime' => $schema->string()->nullable()->description(__('automation.mcp.local_time')),
            'timezone' => $schema->string()->nullable()->description(__('automation.mcp.timezone')),
            'repeat' => $schema->object([
                'type' => $schema->string()->enum(RepeatType::class)->nullable(),
                'hours' => $schema->integer()->min(1)->max(RepeatData::HOURS_LIMIT)->nullable(),
                'minutes' => $schema->integer()->min(RepeatData::MINUTES_MINIMUM)->max(RepeatData::MINUTES_LIMIT)
                    ->nullable(),
                'days' => $schema->array()->items($schema->integer()->min(1)->max(7))->nullable()
                    ->description(__('automation.mcp.days')),
                'missedTimes' => $schema->string()->enum(CatchUp::class)->nullable(),
                'until' => $schema->string()->nullable()->description(__('automation.mcp.until')),
            ]),
            'phrase' => $schema->string()
                ->max(SaidTriggerData::PHRASE_LIMIT)
                ->nullable()
                ->description(__('automation.mcp.phrase')),
            'actorId' => $schema->string()
                ->max(SaidTriggerData::ACTOR_LIMIT)
                ->nullable()
                ->description(__('automation.mcp.speaker')),
            'source' => $schema->string()->max(26)->nullable()->description(__('automation.mcp.source')),
            'key' => $schema->string()->nullable()->description(__('automation.mcp.event_key')),
            'subject' => $schema->string()
                ->max(EventTriggerData::SUBJECT_LIMIT)
                ->nullable()
                ->description(__('automation.mcp.event_subject')),
            'condition' => $schema->object()->nullable()->description(__('automation.mcp.condition')),
            'target' => $schema->string()->nullable()->description(__('automation.check.mcp.target')),
            'command' => $schema->string()->max(CheckTriggerData::COMMAND_LIMIT)->nullable(),
            'everyMinutes' => $schema->integer()->min(0)->max(CheckTriggerData::MINUTES_LIMIT)->nullable(),
            'explanation' => $schema->string()->max(CheckTriggerData::EXPLANATION_LIMIT)->nullable()
                ->description(__('automation.check.mcp.explanation')),
        ])->withoutAdditionalProperties();
    }

    /**
     * What each action works with, for the agent that fills it in.
     */
    private function inputs(): string
    {
        $lines = [];

        foreach ($this->actions->offered() as $key => $action) {
            $lines[] = self::inputsOf($key, $action);
        }

        return implode(' ', $lines);
    }

    /**
     * The names of the values one action works with.
     */
    private static function inputsOf(string $key, Action $action): string
    {
        $names = implode(', ', DraftGapFinder::inputNames(new Some($action)));

        return "{$key}: {$names}.";
    }
}
