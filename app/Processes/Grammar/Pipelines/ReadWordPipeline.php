<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Pipelines\Support\Step;
use App\Processes\Grammar\Pipes\ParseWordSubstitution;
use App\Processes\Grammar\Pipes\RefuseArrayAssignment;
use App\Processes\Grammar\Pipes\SortWord;
use App\Processes\Grammar\Unparsed\UnparsedWord;

/**
 * One word of a simple command: an array assignment start, an assignment or an argument, then its substitutions.
 *
 * @implements PipelineDefinition<UnparsedWord, UnparsedWord>
 *
 * @deprecated
 */
final readonly class ReadWordPipeline implements PipelineDefinition
{
    public string $input = UnparsedWord::class;

    public string $output = UnparsedWord::class;

    public function pipes(): array
    {
        return [
            RefuseArrayAssignment::class,
            SortWord::class,
            Step::conditional(
                fn (UnparsedWord $word) => $word->canContainSubstitution(),
                then: ParseWordSubstitution::class,
            ),
        ];
    }
}
