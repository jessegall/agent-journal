<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\DropJoining;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Removes a link of which the other journal said no, and erases its key. One that has its chat already stays.
 *
 * @extends JournalLinkCommand<null>
 */
#[InternalCommand]
final readonly class DropJoiningCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
    ) {}
}
