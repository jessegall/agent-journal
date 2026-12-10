<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes\Listeners;

use Attribute;

/**
 * The write owner's consent on an event or a group of events: another domain's listener typed on it enforces an
 * invariant of the write, so it may run in the command's transaction.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TransactionListenerConsent {}
