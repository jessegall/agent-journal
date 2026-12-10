<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines\Broken;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use Tests\Fixtures\Pipelines\Counted;
use Tests\Fixtures\Pipelines\CountWord;
use Tests\Fixtures\Pipelines\DropFirstWord;
use Tests\Fixtures\Pipelines\WordText;

/**
 * A pipeline whose second pipe takes words while the first hands it a count, which the pipeline chain test names.
 *
 * @implements PipelineDefinition<WordText, Counted>
 */
final readonly class CountDroppedCountPipeline implements PipelineDefinition
{
    public string $input = WordText::class;

    public string $output = Counted::class;

    public function pipes(): array
    {
        return [
            CountWord::class,
            DropFirstWord::class,
        ];
    }
}
