<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Reminders\Http\Layouts\RemindersPageLayout;
use Domain\Reminders\Models\Reminder;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One reminder beside the list. Opening it changes nothing.
 */
final class ReminderShowPage extends RemindersPageLayout
{
    private const string STATUS_LABEL = 'Status';

    private const string DUE_LABEL = 'Due';

    protected function selectedKey(Request $request): string|null
    {
        return $this->reminderId($request);
    }

    protected function reader(Request $request): Option
    {
        $reminder = $this->reminders->findOrFail($this->reminderId($request));
        $reader = RecordReaderData::from([
            'title' => "Reminder {$reminder->number}",
            'subtitle' => $reminder->title,
            'fields' => $this->fieldsOf($reminder),
            'body' => Optional::create(),
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The reminder's status and when it is due.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Reminder $reminder): array
    {
        return [
            ReaderFieldData::from(['label' => self::STATUS_LABEL, 'value' => $reminder->status->value]),
            ReaderFieldData::from(['label' => self::DUE_LABEL, 'value' => $reminder->due_at->toIso8601String()]),
        ];
    }

    /**
     * The id of the reminder in the address.
     */
    private function reminderId(Request $request): string
    {
        return (string) $request->route('reminder');
    }
}
