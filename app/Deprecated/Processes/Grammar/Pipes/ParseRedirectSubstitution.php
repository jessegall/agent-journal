<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Grammar\Pipelines\ReadSubstitutionsPipeline;
use App\Deprecated\Processes\Grammar\RedirectProgress;
use App\Deprecated\Processes\Grammar\SubstitutionsRead;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the substitutions of a redirect through the substitutions pipeline.
 *
 * @extends PipelineAdapter<RedirectProgress, SubstitutionsRead>
 *
 * @deprecated
 */
final readonly class ParseRedirectSubstitution extends PipelineAdapter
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
        return $input->substitutions;
    }

    protected function back(object $parsedRedirect, object $input): Redirect
    {
        return $input->redirect;
    }
}
