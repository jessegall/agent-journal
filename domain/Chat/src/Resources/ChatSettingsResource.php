<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The stored settings of one chat.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatSettingsResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  bool  $letsSubagentsReadOutside
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly bool $letsSubagentsReadOutside,
    ) {}
}
