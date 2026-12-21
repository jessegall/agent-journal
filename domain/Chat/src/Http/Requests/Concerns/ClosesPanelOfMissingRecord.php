<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Concerns;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;

/**
 * Goes to the chat itself when the record beside it is gone, such as one deleted while it stood open.
 */
trait ClosesPanelOfMissingRecord
{
    /**
     * What a request about a missing record ends with: the way to its chat, with the panel closed.
     */
    private function closedPanel(): HttpResponseException
    {
        $redirect = $this->container->make(Redirector::class);

        return new HttpResponseException($redirect->route('chats.show', ['inbox' => (string) $this->route('inbox')]));
    }
}
