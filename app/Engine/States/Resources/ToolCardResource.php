<?php

declare(strict_types=1);

namespace App\Engine\States\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\States\Data\ToolCardData;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The card of an actor as it is sent out: the rules for its next tool, and whether they still hold.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolCardResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  ToolCardData  $card
     * @param  bool  $isStale
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $sourceDigest
     * @param  Option<string>  $form
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly ToolCardData $card,
        public readonly bool $isStale,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $sourceDigest,
        public readonly Option $form,
    ) {}
}
