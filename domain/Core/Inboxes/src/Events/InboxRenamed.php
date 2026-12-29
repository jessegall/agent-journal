<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox got another name.
 */
final readonly class InboxRenamed extends InboxUpdated implements InboxRenameEvent {}
