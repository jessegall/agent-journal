<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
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
        string $href,
        public readonly string $dueAt,
        public readonly string $state,
    ) {
        parent::__construct(key: $key, label: $label, line: null, href: $href, icon: Icon::Reminder);
    }
}
