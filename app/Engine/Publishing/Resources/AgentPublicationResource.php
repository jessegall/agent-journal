<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The files the journal gives one agent.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentPublicationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $selectedDigest
     * @param  int  $requestedNumber
     * @param  Option<string>  $deliveryFailure
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $selectedDigest,
        public readonly int $requestedNumber,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $deliveryFailure,
    ) {}
}
