<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A job the outbox keeps if it cannot be handed to the queue after commit.
 */
interface RecoverableJob extends Job, RecoverableMessage {}
