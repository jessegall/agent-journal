<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A command that completes the one that yields it, in a transaction of its own right after the commit and before any
 * other message. One dispatched inside an atomic command completes it in its transaction instead. It has to do nothing
 * when it ran before, as the outbox runs it again after a failure or a crash.
 */
interface CompletingCommand extends RecoverableMessage {}
