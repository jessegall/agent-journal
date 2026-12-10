<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Http\Dtos\Redirect;
use App\Processes\Grammar\CompoundProgress;
use App\Processes\Grammar\Pipelines\ReadRedirectPipeline;
use App\Processes\Grammar\Unparsed\UnparsedRedirect;
use App\Processes\Support\PipelineAdapter;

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
