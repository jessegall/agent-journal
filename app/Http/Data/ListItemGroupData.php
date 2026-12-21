<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use BackedEnum;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The group of a list an item stands in, named by the status its records share: its key, its label, its place among the
 * groups, and whether it stays folded until a user opens it.
 */
#[TypeScript]
final class ListItemGroupData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[Hidden]
        public readonly int $position,
        public readonly bool $isFolded,
    ) {}

    /**
     * The group of the status, in the place the order gives it.
     *
     * @param  BackedEnum  $status
     * @param  string  $label
     * @param  list<BackedEnum>  $order  the statuses in the order their groups stand
     * @param  bool  $isFolded
     * @return self
     */
    public static function ofStatus(BackedEnum $status, string $label, array $order, bool $isFolded): self
    {
        $position = (int) array_search($status, $order, true);

        return new self((string) $status->value, $label, $position, $isFolded);
    }
}
