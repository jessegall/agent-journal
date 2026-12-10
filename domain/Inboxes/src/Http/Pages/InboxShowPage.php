<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Pages;

use Domain\Inboxes\Http\Layouts\InboxesPageLayout;
use Domain\Inboxes\Models\Message;
use Illuminate\Http\Request;

/**
 * One inbox beside the list: the inbox and its messages, newest first. Opening it changes nothing.
 */
final class InboxShowPage extends InboxesPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->inboxId($request);
    }

    protected function props(Request $request): array
    {
        $inbox = $this->inboxes->findOrFail($this->inboxId($request));
        $messages = $this->inboxes->messagesOf($inbox)->map(static fn (Message $message) => $message->asResource());

        return [
            'target' => $inbox->asResource(),
            'messages' => $messages->all(),
        ];
    }

    /**
     * The id of the inbox in the address.
     */
    private function inboxId(Request $request): string
    {
        return (string) $request->route('inbox');
    }
}
