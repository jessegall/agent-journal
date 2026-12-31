<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * A repository as its service lists it, and whether the account may write to it.
 */
final class ListedRepositoryData extends JournalData
{
    public function __construct(
        public readonly string $fullName,
        public readonly bool $isPrivate,
        public readonly string $updatedAt,
        public readonly bool $canPush,
    ) {}
}
