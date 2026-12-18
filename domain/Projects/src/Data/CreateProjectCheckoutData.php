<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Projects\Enums\FolderMode;

/**
 * What the actor chooses to work in: the project's own folder or a separate copy.
 */
final class CreateProjectCheckoutData extends JournalData
{
    public function __construct(
        public readonly FolderMode $mode,
    ) {}

    /**
     * The value with only its mode given.
     */
    public static function fromFolderMode(FolderMode $mode): self
    {
        return self::from(['mode' => $mode]);
    }
}
