<?php

declare(strict_types=1);

namespace Domain\Instructions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A shipped piece of instructions, as the journal sends it out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ShippedInstructionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $body
     * @param  string  $shippedKey
     * @param  array<array-key, mixed>  $shippedDigests
     * @param  array<array-key, mixed>  $offeredDigests
     * @param  array<array-key, mixed>  $changedParts
     * @param  array<array-key, mixed>  $replacedParts
     * @param  Option<string>  $removedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $body,
        public readonly string $shippedKey,
        public readonly array $shippedDigests,
        public readonly array $offeredDigests,
        public readonly array $changedParts,
        public readonly array $replacedParts,
        public readonly Option $removedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
