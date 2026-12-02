<?php

declare(strict_types=1);

namespace App\Api\Processes;

use App\Api\Attributes\Endpoint;
use App\Api\Attributes\InPath;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\FromRouteParameter;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Revises a rule proposal against the revision its author read.
 *
 * @implements ApiPayload<ProposalReceived>
 */
#[Endpoint(
    'processes/proposals/{proposal}/revisions',
    'POST',
    ProposalReceived::class,
    ApiEffect::KeyedWrite,
    ReceiptOwner::CommandBus,
)]
final class ReviseProposalPayload extends Data implements ApiPayload
{
    /**
     * @param  array<string, mixed>  $declaration
     */
    public function __construct(
        #[InPath, FromRouteParameter('proposal')]
        public readonly string $proposal,
        public readonly array $declaration,
        #[MapName('expected_revision'), Min(1)]
        public readonly int|null $expectedRevision,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
