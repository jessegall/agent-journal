<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages;

use Domain\Reminders\Http\Layouts\RemindersPageLayout;
use Illuminate\Http\Request;

/**
 * One reminder beside the list. Opening it changes nothing.
 */
final class ReminderShowPage extends RemindersPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->reminderId($request);
    }

    protected function props(Request $request): array
    {
        $reminder = $this->reminders->findOrFail($this->reminderId($request));

        return ['target' => $reminder->asResource()];
    }

    /**
     * The id of the reminder in the address.
     */
    private function reminderId(Request $request): string
    {
        return (string) $request->route('reminder');
    }
}
