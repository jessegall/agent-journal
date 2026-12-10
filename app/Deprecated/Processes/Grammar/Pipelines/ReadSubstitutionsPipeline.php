<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\Pipes\CompleteSubstitution;
use App\Deprecated\Processes\Grammar\Pipes\FindNextSubstitution;
use App\Deprecated\Processes\Grammar\Pipes\ParseFoundSubstitution;
use App\Deprecated\Processes\Grammar\Pipes\QueueWordSegment;
use App\Deprecated\Processes\Grammar\SubstitutionQueue;
use App\Deprecated\Processes\Grammar\SubstitutionsRead;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * Reads every command and process substitution of a word as a line of its own, into children of the owner node.
 *
 * @implements PipelineDefinition<UnparsedSubstitutionWord, SubstitutionsRead>
 *
 * @deprecated
 */
final readonly class ReadSubstitutionsPipeline implements PipelineDefinition
{
    public string $input = UnparsedSubstitutionWord::class;

    public string $output = SubstitutionsRead::class;

    public function pipes(): array
    {
        return [
            QueueWordSegment::class,
            FindNextSubstitution::class,
            Step::repeated(
                [ParseFoundSubstitution::class, FindNextSubstitution::class],
                while: fn (SubstitutionQueue $queue) => $queue->hasFound()
            ),
            CompleteSubstitution::class,
        ];
    }
}
