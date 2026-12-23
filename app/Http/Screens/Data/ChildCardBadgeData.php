<?php

declare(strict_types=1);

namespace App\Http\Screens\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the button of a floating card shows of what is in it.
 */
#[TypeScript]
final class ChildCardBadgeData extends JournalData
{
    /**
     * @param  int  $count  the number beside the icon; 0 shows the icon alone
     * @param  bool  $needsViewer  whether something in the card waits for the viewer
     * @param  bool  $isHidden  whether the card has nothing to show yet, so its button stays away
     */
    public function __construct(
        public readonly int $count = 0,
        public readonly bool $needsViewer = false,
        public readonly bool $isHidden = false,
    ) {}
}
