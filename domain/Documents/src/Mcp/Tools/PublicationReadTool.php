<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Tools\JournalReadTool;
use Domain\Documents\Support\Mcp\Concerns\PublicationArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * @deprecated
 */
abstract class PublicationReadTool extends JournalReadTool
{
    use PublicationArguments;

    /**
     * @return array<string, Type>
     */
    protected function rangeSchema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string(),
            'line_start' => $schema->integer()->min(1),
            'line_end' => $schema->integer()->min(1),
            'character_offset' => $schema->integer()->min(0),
            'continuation' => $schema->string(),
        ];
    }
}
