<?php

declare(strict_types=1);

namespace Domain\Memory\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Memory\Enums\MemoryStatus;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A memory as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class MemoryResource extends JournalResource implements CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $text
     * @param  int  $weight
     * @param  MemoryStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly int $weight,
        public readonly MemoryStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}

    /**
     * What the user reads once the memory is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('memory.resource.created_notice');
    }
}
