<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Domain\Scripts\Data\ScriptDiagnostic;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptRange;
use Spatie\LaravelData\Dto;

final class ScriptCheck extends Dto
{
    /**
     * @param  list<ScriptDiagnostic>  $diagnostics
     * @param  list<ScriptRange>  $tokens
     */
    public function __construct(
        public readonly array $diagnostics,
        public readonly array $tokens,
        public readonly CompiledScript|null $compiled,
        public readonly string $sourceDigest,
        public readonly string $catalogueDigest,
    ) {}
}
