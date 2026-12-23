<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use Closure;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Exceptions\AutomationRefused;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\JsonSchema as JsonSchemaFactory;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Mcp\Request;

/** The definition fields shared by the create and update tools. */
final class AutomationToolFields
{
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

        if (array_diff_key($request->all(), $fields) !== []) {
            throw AutomationRefused::unexpectedToolFields();
        }

        $rules = JsonSchemaFactory::rules(JsonSchemaFactory::object($fields));
        $request->validate($rules);
    }

    /** @return array<string, mixed> */
    public static function definition(JsonSchema $schema): array
    {
        $repeat = $schema->object([
            'type' => $schema->string()->enum(RepeatType::class),
            'hours' => $schema->integer()->min(1)->max(168),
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
            'phrase' => $schema->string()->max(80)->description(__('automation.mcp.phrase'))->required(),
            'actorId' => $schema->string()->max(64)->nullable()->description(__('automation.mcp.speaker')),
        ])->withoutAdditionalProperties();
        $event = $schema->object([
            'type' => $schema->string()->enum([TriggerType::Event->value])->required(),
            'key' => $schema->string()->description(__('automation.mcp.event_key'))->required(),
            'subject' => $schema->string()->max(100)->description(__('automation.mcp.event_subject')),
        ])->withoutAdditionalProperties();
        $trigger = $schema->anyOf([$time, $said, $event]);
        $action = $schema->object([
            'key' => $schema->string()->description(__('automation.mcp.action_key'))->required(),
            'input' => $schema->object(['text' => $schema->string()->required()])
                ->withoutAdditionalProperties()->required(),
        ])->withoutAdditionalProperties();

        return [
            'title' => $schema->string()->required(),
            'trigger' => $trigger->required(),
            'limit' => $schema->string()->enum(Limit::class),
            'action' => $action->required(),
        ];
    }

    /** @return array<string, mixed> */
    public static function target(JsonSchema $schema): array
    {
        return ['automation' => $schema->string()->description(__('automation.mcp.target'))->required()];
    }

    /** @return array<string, mixed> */
    public static function versionedTarget(JsonSchema $schema): array
    {
        return [
            ...self::target($schema),
            'version' => $schema->integer()->min(1)->description(__('automation.mcp.version'))->required(),
        ];
    }
}
