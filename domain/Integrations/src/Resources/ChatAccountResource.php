<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Domain\Integrations\Enums\ChatAccountAccess;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What is set for an account in a chat, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatAccountResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $accountId,
        public readonly ChatAccountAccess $access,
        public readonly bool $isChosen,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
