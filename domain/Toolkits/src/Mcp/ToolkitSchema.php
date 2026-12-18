<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ArrayType;
use Laravel\Mcp\Request;

/**
 * The arguments several tools of the toolkits share.
 */
final class ToolkitSchema
{
    /**
     * A list of toolkits and tools, each by its key, with the text of the key as its description.
     */
    public static function names(JsonSchema $schema, string $textKey): ArrayType
    {
        return $schema->array()->items($schema->string())->description(__($textKey));
    }

    /**
     * The keys an agent sent under the argument.
     *
     * @param  Request  $request
     * @param  string  $argument
     * @return list<string>
     */
    public static function namesIn(Request $request, string $argument): array
    {
        $names = $request->array($argument);

        return array_values(array_map(strval(...), $names));
    }
}
