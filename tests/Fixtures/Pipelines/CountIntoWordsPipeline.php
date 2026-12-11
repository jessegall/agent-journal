<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;

/**
 * A fixture pipeline that declares WordText as its output but ends on the Counted its one pipe hands out.
 *
 * @implements PipelineDefinition<WordText, WordText>
 */
final readonly class CountIntoWordsPipeline implements PipelineDefinition
{
    public string $input = WordText::class;

    public string $output = WordText::class;

    public function pipes(): array
    {
        return [CountWord::class];
    }
}
