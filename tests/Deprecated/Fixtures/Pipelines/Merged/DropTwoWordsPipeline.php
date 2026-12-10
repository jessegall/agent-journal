<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines\Merged;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use Tests\Fixtures\Pipelines\DropFirstWord;
use Tests\Fixtures\Pipelines\WordText;

/**
 * A pipeline of two pipes that only CountAfterTwoWordsPipeline runs, which the pipeline merge test names.
 *
 * @implements PipelineDefinition<WordText, WordText>
 */
final readonly class DropTwoWordsPipeline implements PipelineDefinition
{
    public string $input = WordText::class;

    public string $output = WordText::class;

    public function pipes(): array
    {
        return [
            DropFirstWord::class,
            DropFirstWord::class,
        ];
    }
}
