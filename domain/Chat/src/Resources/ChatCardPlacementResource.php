<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Http\Enums\CardPlace;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Where a user opens a floating card of the chat.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatCardPlacementResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $cardKey,
        public readonly CardPlace $place,
    ) {}
}
