<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Triggers\Data\TriggerFormData;
use App\Engine\Triggers\TriggerFormReader;
use App\Mcp\TriggerRowsSchema;
use Closure;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\ConfiguresAction;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationTriggers;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\JsonSchema as JsonSchemaFactory;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\JsonSchema\Types\AnyOfType;
use Illuminate\JsonSchema\Types\ObjectType;
use Illuminate\JsonSchema\Types\StringType;
use Laravel\Mcp\Request;

/**
 * The definition fields shared by the create and update tools.
 */
final class AutomationToolSchema
{
    public function __construct(
        private readonly ActionRegistry $actions,
        private readonly AutomationTriggers $triggers,
        private readonly TriggerFormReader $forms,
        private readonly TriggerRowsSchema $rows,
    ) {}

    /**
     * Validates write arguments against the tool's schema before building its command.
     *
     * @param  Request  $request
     * @param  Closure(JsonSchema): array<string, mixed>  $schema
     * @return void
     */
    public static function assertArguments(Request $request, Closure $schema): void
    {
        $fields = $schema(new JsonSchemaTypeFactory());

        $rules = JsonSchemaFactory::rules(JsonSchemaFactory::object($fields));

        $request->validate($rules);
    }

    /**
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    public function definition(JsonSchema $schema): array
    {
        $repeat = $schema->object([
            'type' => $schema->string()->enum(RepeatType::class),
            'hours' => $schema->integer()->min(1)->max(RepeatData::HOURS_LIMIT),
            'minutes' => $schema->integer()->min(RepeatData::MINUTES_MINIMUM)->max(RepeatData::MINUTES_LIMIT),
            'days' => $schema->array()
                ->items($schema->integer()->min(1)->max(7))
                ->description(__('automation.mcp.days')),
            'missedTimes' => $schema->string()->enum(CatchUp::class),
            'until' => $schema->string()->description(__('automation.mcp.until')),
        ]);

        $time = $schema->object([
            'type' => $schema->string()->enum([TriggerType::Time->value]),
            'localTime' => $schema->string()->description(__('automation.mcp.local_time'))->required(),
            'timezone' => $schema->string()->description(__('automation.mcp.timezone'))->required(),
            'repeat' => $repeat,
        ])->withoutAdditionalProperties();

        $said = $schema->object([
            'type' => $schema->string()->enum([TriggerType::Said->value])->required(),
            'phrase' => $schema->string()
                ->max(SaidTriggerData::PHRASE_LIMIT)
                ->description(__('automation.mcp.phrase'))
                ->required(),
            'actorId' => $schema->string()
                ->max(SaidTriggerData::ACTOR_LIMIT)
                ->nullable()
                ->description(__('automation.mcp.speaker')),
            'source' => $schema->string()->max(26)->description(__('automation.mcp.source')),
        ])->withoutAdditionalProperties();

        $check = $schema->object([
            'type' => $schema->string()->enum([TriggerType::Check->value])->required(),
            'target' => $schema->string()->description(__('automation.check.mcp.target'))->required(),
            'command' => $schema->string()->max(CheckTriggerData::COMMAND_LIMIT)->required(),
            'everyMinutes' => $schema->integer()->min(0)->max(CheckTriggerData::MINUTES_LIMIT),
            'explanation' => $schema->string()
                ->max(CheckTriggerData::EXPLANATION_LIMIT)
                ->description(__('automation.check.mcp.explanation'))
                ->required(),
        ])->withoutAdditionalProperties();

        $triggers = [$time, $said, $check];
        $eventKeys = array_values(array_diff($this->triggers->keys(), $this->triggers->agentKeys()));

        if ($eventKeys !== []) {
            $triggers[] = $schema->object([
                'type' => $schema->string()->enum([TriggerType::Event->value])->required(),
                'key' => $schema->string()->enum($eventKeys)->description(__('automation.mcp.event_key'))->required(),
                'subject' => $schema->string()
                    ->max(EventTriggerData::SUBJECT_LIMIT)
                    ->description(__('automation.mcp.event_subject')),
                'source' => $schema->string()->max(26)->description(__('automation.mcp.source')),
            ])->withoutAdditionalProperties();
        }

        $trigger = $schema->anyOf([...$triggers, ...$this->agentTriggers($schema)]);
        $action = $this->actionSchema($schema);

        return [
            'title' => $schema->string()->description(__('automation.check.mcp.title')),
            'trigger' => $trigger->required(),
            'limit' => $schema->string()->enum(Limit::class),
            'action' => $action->required(),
            'integrations' => $schema->object()->description(__('automation.mcp.integrations')),
        ];
    }

    /**
     * One shape for each event that happens to an agent, with the values its condition asks.
     *
     * @param  JsonSchema  $schema
     * @return list<ObjectType>
     */
    private function agentTriggers(JsonSchema $schema): array
    {
        $offered = $this->triggers->agentKeys();

        $forms = array_filter(
            $this->forms->shapes(),
            static fn (TriggerFormData $form): bool => in_array($form->key, $offered, true),
        );

        return array_values(array_map(
            fn (TriggerFormData $form): ObjectType => $schema->object([
                'type' => $schema->string()->enum([TriggerType::Event->value])->required(),
                'key' => $schema->string()->enum([$form->key])->required(),
                'source' => $schema->string()->max(26)->description(__('automation.mcp.source')),
                'condition' => $schema->object($this->rows->fieldsOf($schema, $form))
                    ->withoutAdditionalProperties()
                    ->description($form->label),
            ])->withoutAdditionalProperties(),
            $forms,
        ));
    }

    /**
     * The shape of each action, those that send to a chat first.
     */
    private function actionSchema(JsonSchema $schema): AnyOfType
    {
        $actions = $this->actions->offered();
        $messages = array_filter($actions, static fn (Action $action): bool => $action->describe()->sendsToChat);
        $choices = [];

        foreach ([...$messages, ...$actions] as $key => $action) {
            $input = $schema->object($this->inputOf($action, $schema))->withoutAdditionalProperties();

            $choices[] = $schema->object([
                'key' => $schema->string()->enum([$key])->required(),
                'input' => $input->required(),
            ])->withoutAdditionalProperties();
        }

        return $schema->anyOf($choices);
    }

    /**
     * What the action takes: the fields it describes itself, or else a text and, for one that can send to another chat,
     * where to.
     *
     * @param  Action  $action
     * @param  JsonSchema  $schema
     * @return array<string, StringType>
     */
    private function inputOf(Action $action, JsonSchema $schema): array
    {
        $fields = [];

        if ($action instanceof ConfiguresAction) {
            foreach ($action->inputFields() as $name => $isRequired) {
                $field = $schema->string();

                $fields[$name] = $isRequired ? $field->required() : $field;
            }

            return $fields;
        }

        $fields['text'] = $schema->string()->required();

        foreach ($action->chatField() as $field) {
            $fields[$field] = $schema->string()->max(26)->description(__('automation.mcp.destination'));
        }

        return $fields;
    }

    /**
     * The other chat of the user a tool works in instead of the agent's own.
     */
    public static function chat(JsonSchema $schema): StringType
    {
        return $schema->string()->description(__('automation.mcp.chat'));
    }

    /**
     * The automation a tool is about, by its id.
     */
    public static function target(JsonSchema $schema): StringType
    {
        return $schema->string()->description(__('automation.mcp.target'))->required();
    }

    /**
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    public static function versionedTarget(JsonSchema $schema): array
    {
        return [
            'automation' => self::target($schema),
            'chat' => self::chat($schema),
            'version' => $schema->integer()->min(1)->description(__('automation.mcp.version'))->required(),
        ];
    }
}
