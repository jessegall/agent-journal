<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;

/**
 * A fixture pipeline with steps listed inline: it drops all words but the last, one each round, then counts what is
 * left through a chosen step, the nested counting pipeline or CountNothing for an empty text.
 *
 * @implements PipelineDefinition<WordText, Counted>
 */
final readonly class CountLastWordPipeline implements PipelineDefinition
{
    public string $input = WordText::class;

    public string $output = Counted::class;

    public function pipes(): array
    {
        return [
            Step::repeated(
                DropFirstWord::class,
                while: fn (WordText $words) => str_word_count($words->text) > 1
            ),
            Step::conditional(
                fn (WordText $words) => $words->text,
                then: CountWordsPipeline::class,
                else: CountNothing::class
            ),
        ];
    }
}
