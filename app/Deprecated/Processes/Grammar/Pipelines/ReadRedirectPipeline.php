<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Grammar\Pipes\ParseRedirectSubstitution;
use App\Deprecated\Processes\Grammar\Pipes\ParseRedirectTarget;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedRedirect;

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
