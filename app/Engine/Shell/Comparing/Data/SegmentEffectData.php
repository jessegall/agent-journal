<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing\Data;

use App\Engine\Data\JournalData;

/**
 * What one command of a line does.
 */
final class SegmentEffectData extends JournalData
{
    /**
     * @param  list<string>  $actions
     * @param  list<string>  $unresolved  why it is not known
     * @param  list<string>  $tools  the tools it is, such as a test runner
     * @param  bool  $isReadOnly  whether it is proven that it leaves every file as it is
     */
    public function __construct(
        public readonly array $actions,
        public readonly array $unresolved,
        public readonly array $tools,
        public readonly bool $isReadOnly,
    ) {}
}
