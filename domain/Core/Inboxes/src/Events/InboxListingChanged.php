<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A chat was taken out of the lists or put back in them.
 */
final readonly class InboxListingChanged extends InboxUpdated {}
