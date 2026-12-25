<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A checked repository as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class CheckedRepositoryResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $accountId
     * @param  string  $inboxId
     * @param  string  $repository
     * @param  Carbon  $createdAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly string $inboxId,
        public readonly string $repository,
        public readonly Carbon $createdAt,
    ) {}
}
