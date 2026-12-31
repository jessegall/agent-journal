<?php

declare(strict_types=1);

namespace Domain\Screenshots\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Domain\Screenshots\Enums\BrowserState;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The browser a chat asked for, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class BrowserInstallResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly BrowserState $state,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
