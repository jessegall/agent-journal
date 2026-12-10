<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Reminders\Http\Requests\ReminderRequest;

/**
 * The reminder the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class ReminderReaderResolver implements PageResolver
{
    private const string STATUS_LABEL = 'Status';

    private const string DUE_LABEL = 'Due';

    public function __construct(private ReminderRequest $request) {}

    /**
     * The reminder's reader.
     */
    public function resolve(): RecordReaderData
    {
        $reminder = $this->request->reminder();

        return RecordReaderData::titled("Reminder {$reminder->number}")
            ->withSubtitle($reminder->title)
            ->withField(self::STATUS_LABEL, $reminder->status->value)
            ->withField(self::DUE_LABEL, $reminder->due_at->toIso8601String());
    }
}
