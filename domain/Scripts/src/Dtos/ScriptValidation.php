<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptDiagnostic;
use Domain\Scripts\Data\ScriptRange;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ScriptValidation extends Dto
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
