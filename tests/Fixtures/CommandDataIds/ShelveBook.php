<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandDataIds;

use App\Engine\Bus\Command;
use Spatie\LaravelData\Data;

final readonly class ShelveBookCommand extends Command
{
    public function __construct(
        public string $actorId,
        public string $shelfId,
        public ShelveBookData $data,
    ) {}
}

final class ShelveBookData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $authorId,
        public readonly array $tagIds = [],
    ) {}
}

final class BookListItemData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
    ) {}
}
