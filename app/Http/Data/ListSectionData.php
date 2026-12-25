<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use BackedEnum;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the lists on a list page: its key, the name in its heading, how many items it holds on all pages together,
 * whether it holds the rest, which needs no heading when it stands alone, whether a user can fold it, and whether it
 * starts folded, and how many of its groups it leaves out until a user asks for them.
 */
#[TypeScript]
final class ListSectionData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int $total,
        public readonly bool $isRest,
        public readonly bool $isFolding = false,
        public readonly bool $isFolded = false,
        public readonly int $hiddenGroupCount = 0,
    ) {}

    /**
     * A list with a heading of its own.
     */
    public static function of(BackedEnum $section, string $label, int $total): self
    {
        return new self((string) $section->value, $label, $total, false);
    }

    /**
     * The list of what stands in none of the others.
     */
    public static function ofRest(BackedEnum $section, string $label, int $total): self
    {
        return new self((string) $section->value, $label, $total, true);
    }

    /**
     * The list of the records in the group, which folds as the group does in a panel.
     */
    public static function ofGroup(ListItemGroupData $group, int $total): self
    {
        return self::from([
            'key' => $group->key,
            'label' => $group->label,
            'total' => $total,
            'isFolding' => true,
            'isFolded' => $group->isFolded,
        ]);
    }

    /**
     * The list as one that folds, open until a user folds it.
     */
    public function folding(): self
    {
        return clone ($this, ['isFolding' => true]);
    }

    /**
     * The list without some of its groups.
     */
    public function hidingGroups(int $count): self
    {
        return clone ($this, ['hiddenGroupCount' => $count]);
    }

    /**
     * Whether the list holds any item.
     */
    public function hasItems(): bool
    {
        return $this->total > 0;
    }
}
