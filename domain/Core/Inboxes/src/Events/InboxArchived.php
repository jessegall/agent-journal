<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was put in the archive.
 */
final readonly class InboxArchived extends InboxUpdated implements InboxArchiveEvent {}
