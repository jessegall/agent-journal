<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Reminders\Models\Reminder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reminder's row: its title, when it is due, and its state.
 */
#[TypeScript]
final class ReminderListItemData extends ListPageItemData
{
    public function __construct(
        string $key,
        string $label,
        public readonly string $dueAt,
        public readonly string $state,
        Option $href,
    ) {
        parent::__construct(key: $key, label: $label, line: new None(), icon: Icon::Reminder, href: $href);
    }

    /**
     * The reminder as an item of the reminders list.
     */
    public static function fromReminder(Reminder $reminder): ListPageItemData
    {
        $href = route('reminders.show', $reminder->id);
        $dueAt = $reminder->due_at->toIso8601String();
        $state = $reminder->status->label();

        $item = self::from(
            [
                'key' => $reminder->id,
                'label' => $reminder->title,
                'href' => $href,
                'dueAt' => $dueAt,
                'state' => $state,
            ],
        );

        return $item->withIconStatus($reminder->status->iconStatus(), $state);
    }
}
