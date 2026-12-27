<?php

declare(strict_types=1);

namespace Tests\Fixtures\NameGrammar;

use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * A tool with a field of a refused name.
 */
final class GreetingTool
{
    /**
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'whose' => $schema->string()->required(),
            'limit' => $schema->integer(),
        ];
    }
}
