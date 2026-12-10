<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\CompoundProgress;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\AttachRedirectToCompound;
use App\Deprecated\Processes\Grammar\Pipes\CloseCompoundNode;
use App\Deprecated\Processes\Grammar\Pipes\OpenCompoundNode;
use App\Deprecated\Processes\Grammar\Pipes\ParseCompoundList;
use App\Deprecated\Processes\Grammar\Pipes\SkipCompoundClosingToken;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCompound;

/**
 * ( list ) redirects | { list } redirects: the list inside runs through the list pipeline again, one level deeper.
 *
 * @implements PipelineDefinition<UnparsedCompound, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadCompoundPipeline implements PipelineDefinition
{
    public string $input = UnparsedCompound::class;

    public string $output = NodeRead::class;

    public function pipes(): array
    {
        return [
            OpenCompoundNode::class,
            ParseCompoundList::class,
            SkipCompoundClosingToken::class,
            Step::repeated(
                AttachRedirectToCompound::class,
                while: fn (CompoundProgress $segments) => $segments->isAtRedirect()
            ),
            CloseCompoundNode::class,
        ];
    }
}
