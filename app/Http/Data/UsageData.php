<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of something is used, as a part of the whole from 0 to 1, with its label, such as the free room of a disk.
 */
#[TypeScript]
final class UsageData extends JournalData
{
    public function __construct(
        public readonly float $fraction,
        public readonly string $label,
    ) {}

    /**
     * The bar of an agent's context filled to this percent of its window.
     */
    public static function ofContext(int $percent): self
    {
        $label = __('core.usage.context', ['percent' => $percent]);

        return self::from([
            'fraction' => $percent / 100,
            'label' => $label,
        ]);
    }
}
