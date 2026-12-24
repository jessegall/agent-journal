<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ReceiveExchange;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Takes what the other journal of a link sends, and gives back what this one has for it.
 *
 * @extends JournalLinkCommand<ExchangeData>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReceiveExchangeCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
        public ExchangeData $data,
    ) {}
}
