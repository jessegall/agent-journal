<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class GithubCloneOutputData extends Data
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(public readonly array $lines = []) {}
}
