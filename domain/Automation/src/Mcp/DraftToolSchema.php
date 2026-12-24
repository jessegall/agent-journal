<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Action;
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
                'key' => $schema->string()->enum(array_keys($this->actions->all()))->nullable(),
                'input' => $schema->object()->description($this->inputs()),
            ])->withoutAdditionalProperties(),
            'integrations' => $schema->object()->description(__('automation.mcp.integrations')),
        ];
    }

    /**
     * What a tool answers about a draft it made or changed: its id, its version and what is left of it.
     *
     * @param  AutomationDraftResource  $draft
     * @return array<string, mixed>
     */
    public function receiptOf(AutomationDraftResource $draft): array
    {
        return [
            'id' => $draft->id,
            'version' => $draft->version,
            'left' => $this->gaps->in(
                new DraftDefinition($draft->fields),
                RecordReference::fromText($draft->place),
            ),
        ];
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
                'hours' => $schema->integer()->min(1)->max(168)->nullable(),
                'days' => $schema->array()->items($schema->integer()->min(1)->max(7))->nullable()
                    ->description(__('automation.mcp.days')),
                'missedTimes' => $schema->string()->enum(CatchUp::class)->nullable(),
                'until' => $schema->string()->nullable()->description(__('automation.mcp.until')),
            ]),
            'phrase' => $schema->string()->max(80)->nullable()->description(__('automation.mcp.phrase')),
            'actorId' => $schema->string()->max(64)->nullable()->description(__('automation.mcp.speaker')),
            'source' => $schema->string()->max(26)->nullable()->description(__('automation.mcp.source')),
            'key' => $schema->string()->nullable()->description(__('automation.mcp.event_key')),
            'subject' => $schema->string()->max(100)->nullable()->description(__('automation.mcp.event_subject')),
            'target' => $schema->string()->nullable()->description(__('automation.check.mcp.target')),
            'command' => $schema->string()->max(4000)->nullable(),
            'everyMinutes' => $schema->integer()->min(0)->max(525600)->nullable(),
            'explanation' => $schema->string()->max(600)->nullable()
                ->description(__('automation.check.mcp.explanation')),
        ])->withoutAdditionalProperties();
    }

    /**
     * What each action works with, for the agent that fills it in.
     */
    private function inputs(): string
    {
        $lines = [];

        foreach ($this->actions->all() as $key => $action) {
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
