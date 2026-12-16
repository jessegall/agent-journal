<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\ListPageItemData;
use Domain\Toolkits\Models\ToolkitEntry;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A catalogue entry in the list: its name with what it holds under it, among the entries a profile has on or those none
 * has.
 */
#[TypeScript]
final class ToolkitEntryListItemData extends ListPageItemData
{
    /**
     * The entry's item with what it holds, and how many profiles have it on.
     */
    public static function summarized(ToolkitEntry $entry, string $summary, int $profileCount): ListPageItemData
    {
        $item = self::of($entry->id, $entry->name, $entry->type->icon(), route('toolkits.show', $entry->id));

        if ($profileCount === 0) {
            return $item->withLine($summary)->inSection(__('toolkits.sections.disabled'));
        }

        $profiles = trans_choice('toolkits.profiles', $profileCount);

        return $item->withLine("{$summary} · {$profiles}")->inSection(__('toolkits.sections.enabled'));
    }
}
