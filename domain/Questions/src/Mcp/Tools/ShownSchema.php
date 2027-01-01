<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use Domain\Questions\Data\QuestionShowData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ArrayType;

/**
 * The argument that names what a question shows, the same for making one and giving a new version.
 */
final readonly class ShownSchema
{
    /**
     * The list of records, each with its name.
     */
    public static function of(JsonSchema $schema): ArrayType
    {
        return $schema->array()
            ->items($schema->object([
                'record' => $schema->string()
                    ->description(__('questions.mcp.tools.create.shown.record.description'))
                    ->required(),
                'name' => $schema->string()
                    ->description(__('questions.mcp.tools.create.shown.name.description'))
                    ->required(),
            ]))
            ->max(QuestionShowData::SHOWN_LIMIT);
    }
}
