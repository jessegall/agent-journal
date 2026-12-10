<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

/**
 * A place messages are addressed to, such as an agent's inbox, by its stable id.
 *
 * @deprecated
 */
interface LabelledInbox
{
    /**
     * The id messages to this inbox are addressed to.
     */
    public function inboxId(): string;
}
