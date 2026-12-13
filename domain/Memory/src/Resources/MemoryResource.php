<?php

declare(strict_types=1);

namespace Domain\Memory\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Memory\Enums\MemoryStatus;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A memory as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MemoryResource extends JournalResource implements CreatedNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly int $weight,
        public readonly MemoryStatus $status,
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
