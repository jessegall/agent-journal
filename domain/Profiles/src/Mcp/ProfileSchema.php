<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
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
     * The program, the model and the effort as arguments of a tool, with what each program offers.
     *
     * @return array<string, StringType>
     */
    public static function start(JsonSchema $schema, AccountProviderRegistry $providers): array
    {
        $models = [];
        $efforts = [];

        foreach ($providers->all() as $provider) {
            $models[] = "{$provider->key()}: ".implode(', ', $provider->modelKeys());

            $efforts[] = "{$provider->key()}: ".implode(', ', $provider->effortKeys());
        }

        $modelText = 'The model the agent runs on. '.implode('. ', $models).'.';
        $effortText = 'How hard the agent thinks. '.implode('. ', $efforts).'.';

        return [
            'program' => $schema->string()->enum($providers->keys())->description('The program the agent runs on.'),
            'model' => $schema->string()->description($modelText),
            'effort' => $schema->string()->description($effortText),
        ];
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
                ->description("What the program's own tools may do; empty for everything."),
            'journalTools' => $schema->array()
                ->items($schema->string())
                ->description("Names of the journal's tools it may use, such as scripts_update; empty for every one."),
            'folders' => $schema->array()
                ->items($schema->string())
                ->description('The folders whose files it may change, from the root of the project; empty for all.'),
        ])->description('What an agent of the profile may use.');
    }

    /**
     * The requirements as the argument of a tool.
     */
    public static function requirements(JsonSchema $schema): ArrayType
    {
        $requirement = $schema->object([
            'name' => $schema->string()->description('What it checks in a word or two, such as Tests.')->required(),
            'command' => $schema->string()->description('One command, without && or a pipe.')->required(),
        ]);

        return $schema->array()
            ->items($requirement)
            ->description('The commands that must pass before an agent that changed files stops.');
    }
}
