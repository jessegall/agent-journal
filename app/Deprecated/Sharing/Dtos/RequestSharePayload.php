<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Dtos;

use App\Deprecated\Data\Casts\CallKeyCast;
use App\Deprecated\Data\Transformers\CallKeyTransformer;
use App\Deprecated\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Dto;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Proposes sharing a record; its owner approves it. The request key keeps a retry one proposal.
 *
 * @deprecated
 */
final class RequestSharePayload extends Dto
{
    public function __construct(
        #[Regex('/^[a-z][a-z-]*$/')]
        public readonly string $alias,
        #[Regex('/^[1-9][0-9]{0,18}$/')]
        public readonly string $number,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
