<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;
use Domain\JournalLinks\Enums\RemoteMemberType;

/**
 * A member of the other side of a shared chat, as the other journal names it.
 */
final class NewRemoteMember extends JournalDto
{
    public function __construct(
        #[ExternalId('another journal')]
        public readonly string $remoteId,
        public readonly string $name,
        public readonly RemoteMemberType $type,
    ) {}
}
