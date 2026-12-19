<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was taken out of the archive.
 */
final readonly class InboxUnarchived extends InboxUpdated {}
