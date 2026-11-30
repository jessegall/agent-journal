<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\Messages\Enums\ReaderAction;
use App\Support\ActorReference;

/**
 * Decides from a reader's profile or role what it does with a message it read.
 */
interface MessageReaderPolicy
{
    /**
     * The reader's authorized answer to its first read of a message, which its profile or role alone decides.
     */
    public function actionFor(ActorReference $reader): ReaderAction;
}
