<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\View;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One reminder in the Reminders list: its title and its state, and when it is due, which the row shows in the
 * viewer's own time.
 *
 * @deprecated
 */
#[TypeScript]
final class ReminderListItemData extends ListPageItemData
{
    public function __construct(
        string $key,
        string $label,
        public readonly CarbonImmutable $dueAt,
        public readonly string $state,
    ) {
        parent::__construct(key: $key, label: $label, icon: Icon::Reminder);
    }
}
