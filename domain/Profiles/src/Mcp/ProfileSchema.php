<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\ToolType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ArrayType;
use Illuminate\JsonSchema\Types\ObjectType;
use Illuminate\JsonSchema\Types\StringType;

/**
 * How a tool describes what a profile allows and what it requirements.
 */
final class ProfileSchema
{
    /**
     * The driver, the model and the effort as arguments of a tool, with what each driver offers.
     *
     * @param  JsonSchema  $schema
     * @param  list<AccountProvider>  $providers  the drivers to name
     * @return array<string, StringType>
     */
    public static function start(JsonSchema $schema, array $providers): array
    {
        $models = [];
        $efforts = [];

        foreach ($providers as $provider) {
            $models[] = "{$provider->key()}: ".implode(', ', $provider->models()->keys());

            $efforts[] = "{$provider->key()}: ".implode(', ', $provider->models()->effortKeys());
        }

        $modelText = __('profiles.mcp.schema.start.model_text', ['value' => implode('. ', $models)]);
        $effortText = __('profiles.mcp.schema.start.effort_text', ['value' => implode('. ', $efforts)]);

        return [
            'driver' => $schema->string()
                ->enum(self::keysOf($providers))
                ->description(__('profiles.mcp.schema.start.driver.description')),
            'model' => $schema->string()->description($modelText),
            'effort' => $schema->string()->description($effortText),
        ];
    }

    /**
     * The model and effort of each driver beside the preferred one, as the argument of a tool.
     *
     * @param  JsonSchema  $schema
     * @param  list<AccountProvider>  $providers
     * @return ArrayType
     */
    public static function choices(JsonSchema $schema, array $providers): ArrayType
    {
        $choice = $schema->object([
            'driver' => $schema->string()->enum(self::keysOf($providers))->required(),
            'model' => $schema->string()->required(),
            'effort' => $schema->string()->required(),
        ]);

        return $schema->array()->items($choice)->description(__('profiles.mcp.schema.choices.description'));
    }

    /**
     * The keys of the providers.
     *
     * @param  list<AccountProvider>  $providers
     * @return list<string>
     */
    private static function keysOf(array $providers): array
    {
        return array_map(static fn (AccountProvider $provider): string => $provider->key(), $providers);
    }

    /**
     * The image the agents start on as the argument of a tool.
     */
    public static function image(JsonSchema $schema): StringType
    {
        return $schema->string()->description(__('profiles.mcp.schema.image.description'));
    }

    /**
     * The access as the argument of a tool.
     */
    public static function access(JsonSchema $schema): ObjectType
    {
        $types = array_column(ToolType::cases(), 'value');

        return $schema->object([
            'tools' => $schema->array()
                ->items($schema->string()->enum($types))
                ->description(__('profiles.mcp.schema.access.tools.description')),
            'journalTools' => $schema->array()
                ->items($schema->string())
                ->description(__('profiles.mcp.schema.access.journal_tools.description')),
            'folders' => $schema->array()
                ->items($schema->string())
                ->description(__('profiles.mcp.schema.access.folders.description')),
            'onlyReads' => $schema->boolean()->description(__('profiles.mcp.schema.access.only_reads.description')),
            'canStartAgents' => $schema->boolean()->description(
                __('profiles.mcp.schema.access.journal_dispatch.description'),
            ),
            'canStartNativeAgents' => $schema->boolean()->description(
                __('profiles.mcp.schema.access.native_dispatch.description'),
            ),
            'addresses' => $schema->array()
                ->items(self::address($schema))
                ->description(__('profiles.mcp.schema.access.addresses.description')),
        ])->description(__('profiles.mcp.schema.access.description'));
    }

    /**
     * Why the agent needs an address of the access, as the argument of a tool.
     */
    public static function reason(JsonSchema $schema): StringType
    {
        return $schema->string()->description(__('profiles.mcp.schema.reason.description'));
    }

    /**
     * One address with its port, as part of the access.
     */
    private static function address(JsonSchema $schema): ObjectType
    {
        return $schema->object([
            'address' => $schema->string()->required(),
            'port' => $schema->integer()->required(),
        ]);
    }

    /**
     * The requirements as the argument of a tool.
     */
    public static function requirements(JsonSchema $schema): ArrayType
    {
        $requirement = $schema->object([
            'name' => $schema->string()
                ->description(__('profiles.mcp.schema.requirements.name.description'))
                ->required(),
            'command' => $schema->string()
                ->description(__('profiles.mcp.schema.requirements.command.description'))
                ->required(),
        ]);

        return $schema->array()
            ->items($requirement)
            ->description(__('profiles.mcp.schema.requirements.description'));
    }
}
