<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Grammar\CompoundProgress;
use App\Deprecated\Processes\Grammar\Pipelines\ReadRedirectPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedRedirect;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads a redirect after a subshell or group through the redirect pipeline.
 *
 * @extends PipelineAdapter<CompoundProgress, Redirect>
 *
 * @deprecated
 */
final readonly class AttachRedirectToCompound extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadRedirectPipeline::class;
    }

    protected function produces(): string
    {
        return Redirect::class;
    }

    protected function into(object $input): UnparsedRedirect
    {
        return $input->toParse->redirect($input->node);
    }

    protected function back(object $parsedRedirect, object $input): CompoundProgress
    {
        return $input->withRedirect($parsedRedirect);
    }
}
