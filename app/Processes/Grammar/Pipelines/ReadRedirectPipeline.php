<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Http\Dtos\Redirect;
use App\Processes\Grammar\Pipes\ParseRedirectSubstitution;
use App\Processes\Grammar\Pipes\ParseRedirectTarget;
use App\Processes\Grammar\Unparsed\UnparsedRedirect;

/**
 * A redirect operator with its target word or here-document; the substitutions in either are read as children.
 *
 * @implements PipelineDefinition<UnparsedRedirect, Redirect>
 *
 * @deprecated
 */
final readonly class ReadRedirectPipeline implements PipelineDefinition
{
    public string $input = UnparsedRedirect::class;

    public string $output = Redirect::class;

    public function pipes(): array
    {
        return [
            ParseRedirectTarget::class,
            ParseRedirectSubstitution::class,
        ];
    }
}
