<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\Pipelines\ReadSubstitutionsPipeline;
use App\Deprecated\Processes\Grammar\SubstitutionsRead;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedWord;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * The substitutions of an argument or assignment are read as children of its command.
 *
 * @extends PipelineAdapter<UnparsedWord, SubstitutionsRead>
 *
 * @deprecated
 */
final readonly class ParseWordSubstitution extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadSubstitutionsPipeline::class;
    }

    protected function produces(): string
    {
        return SubstitutionsRead::class;
    }

    protected function into(object $input): UnparsedSubstitutionWord
    {
        return $input->substitutions();
    }

    protected function back(object $parsedWord, object $input): UnparsedWord
    {
        return $input;
    }
}
