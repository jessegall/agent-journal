<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Http\Dtos\Redirect;
use App\Processes\Grammar\Pipelines\ReadSubstitutionsPipeline;
use App\Processes\Grammar\RedirectProgress;
use App\Processes\Grammar\SubstitutionsRead;
use App\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;
use App\Processes\Support\PipelineAdapter;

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
