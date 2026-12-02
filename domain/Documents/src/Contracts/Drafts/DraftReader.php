<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts\Drafts;

use Domain\Documents\Data\RetainedDraftView;

interface DraftReader
{
    /**
     * The kept draft as its reader shows it.
     */
    public function draft(string $id): RetainedDraftView;
}
