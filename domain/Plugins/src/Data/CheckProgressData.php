<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many of its files a check looked at.
 */
#[TypeScript]
final class CheckProgressData extends JournalData
{
    public function __construct(
        public readonly int $checked,
        public readonly int $total,
    ) {}

    /**
     * What was checked of all there is.
     */
    public static function of(int $checked, int $total): self
    {
        return self::from([
            'checked' => $checked,
            'total' => $total,
        ]);
    }
}
