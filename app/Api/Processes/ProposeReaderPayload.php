<?php

declare(strict_types=1);

namespace App\Api\Processes;

use App\Api\Attributes\Endpoint;
use App\Api\Attributes\InPath;
use App\Api\Contracts\Domains\ApiPayload;
use App\CommandRules\Data\ReaderDefinition;
use App\Processes\Enums\ApiEffect;
use Spatie\LaravelData\Attributes\FromRouteParameter;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Proposes a reader for a held command's output, as a draft to prove.
 *
 * @implements ApiPayload<ReaderProposed>
 */
#[Endpoint('processes/requests/{commandRequest}/readers', 'POST', ReaderProposed::class, ApiEffect::Read)]
final class ProposeReaderPayload extends Data implements ApiPayload
{
    public function __construct(
        #[InPath, FromRouteParameter('commandRequest')]
        public readonly string $commandRequest,
        #[MapName('declaration_revision'), Min(1)]
        public readonly int $declarationRevision,
        public readonly ReaderDefinition $definition,
    ) {}
}
