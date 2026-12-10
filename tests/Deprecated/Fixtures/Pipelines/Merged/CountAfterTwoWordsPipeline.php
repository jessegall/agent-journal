<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines\Merged;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use Tests\Fixtures\Pipelines\Counted;
use Tests\Fixtures\Pipelines\CountWord;
use Tests\Fixtures\Pipelines\WordText;

/**
 * Counts the words after the first two, through a small pipeline that only it runs.
 *
 * @implements PipelineDefinition<WordText, Counted>
 */
final readonly class CountAfterTwoWordsPipeline implements PipelineDefinition
{
    public string $input = WordText::class;

    public string $output = Counted::class;

    public function pipes(): array
    {
        return [
            DropTwoWordsPipeline::class,
            CountWord::class,
        ];
    }
}
