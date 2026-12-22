<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The stored preference of one chat member.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatPreferenceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  bool  $isFavorite
     * @param  Option<float>  $pinnedPosition
     * @param  Option<float>  $tabPosition
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly bool $isFavorite,
        public readonly Option $pinnedPosition,
        public readonly Option $tabPosition,
    ) {}
}
