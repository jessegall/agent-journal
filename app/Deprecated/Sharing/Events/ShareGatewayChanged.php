<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Sharing\Concerns\ChangesShareList;
use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use DateTimeImmutable;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * The owner configured a gateway revision or disabled one. Raised after the transaction committed; it carries the
 * configuration, its version and whether it is now disabled, never a setting or secret. The owner's open sharing pages
 * reread on it.
 *
 * @deprecated
 */
final readonly class ShareGatewayChanged implements ClientUpdate, ListSubjectFact, ShareEvent, ShareGatewayEvent
{
    use ChangesShareList;

    public function __construct(
        public string $configurationId,
        public int $configurationVersion,
        public bool $isDisabled,
        public DateTimeImmutable $occurredAt,
    ) {}
}
