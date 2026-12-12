<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp;

use App\Engine\Drivers\Enums\ToolType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ObjectType;

/**
 * How a tool describes the access of a profile.
 */
final class ProfileAccessSchema
{
    /**
     * The access as the argument of a tool.
     */
    public static function of(JsonSchema $schema): ObjectType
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
}
