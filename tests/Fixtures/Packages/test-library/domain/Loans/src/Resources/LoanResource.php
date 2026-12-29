<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A loan as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class LoanResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $shelfId,
        public readonly string $title,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
