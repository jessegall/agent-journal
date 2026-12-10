<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use App\Deprecated\Actors\Contracts\StoredActor;
/**
 * A kind of actor a request or a command line may name, such as the recipient of work or of a question.
 *
 * @deprecated
 */
interface RecipientActor extends StoredActor
{
    /**
     * The name the actor is shown by.
     */
    public function displayName(): string;
}
