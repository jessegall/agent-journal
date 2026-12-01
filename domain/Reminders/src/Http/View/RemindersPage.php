<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\View;

use Domain\Reminders\Data\ReminderList;
use Domain\Reminders\Http\Requests\RemindersRequest;
use Domain\Reminders\Resolvers\Support\ReminderReader;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Reminders page: one page of the calling actor's own reminders.
 */
#[TypeScript]
final class RemindersPage extends Data
{
    public readonly Lazy|ReminderList $reminders;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ReminderReader::class)]
        public readonly ReminderReader $reader,
        #[Hidden, FromContainer(RemindersRequest::class)]
        public readonly RemindersRequest $request,
    ) {
        $this->reminders = Lazy::closure(fn () => $this->resolveReminders());
    }

    // ----------[ Resolvers ]----------

    private function resolveReminders(): ReminderList
    {
        return $this->reader->own($this->request->pageNumber());
    }
}
