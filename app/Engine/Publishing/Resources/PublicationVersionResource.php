<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One version of the files an agent gets: its number and the digest of its file list.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PublicationVersionResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $digest,
    ) {}
}
