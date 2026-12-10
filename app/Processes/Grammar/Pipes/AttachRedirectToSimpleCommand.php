<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Http\Dtos\Redirect;
use App\Processes\Grammar\Pipelines\ReadRedirectPipeline;
use App\Processes\Grammar\SimpleCommandDraft;
use App\Processes\Grammar\Unparsed\UnparsedRedirect;
use App\Processes\Support\PipelineAdapter;

/**
 * Reads a redirect of a simple command through the redirect pipeline.
 *
 * @extends PipelineAdapter<SimpleCommandDraft, Redirect>
 *
 * @deprecated
 */
final readonly class AttachRedirectToSimpleCommand extends PipelineAdapter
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
        return $input->toParse->redirect($input->segments->node);
    }

    protected function back(object $parsedRedirect, object $input): SimpleCommandDraft
    {
        return $input->withRedirect($parsedRedirect);
    }
}
