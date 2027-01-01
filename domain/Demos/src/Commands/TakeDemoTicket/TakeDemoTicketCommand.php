<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\TakeDemoTicket;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * A one-time code arrives at a demo's address from a page, and is spent for the cookie of that address.
 *
 * @extends Command<Option<string>>
 */
final readonly class TakeDemoTicketCommand extends Command
{
    public function __construct(
        #[SensitiveParameter]
        public string $ticket,
        public string $journalOrigin,
        public string $doorOrigin,
    ) {}
}
