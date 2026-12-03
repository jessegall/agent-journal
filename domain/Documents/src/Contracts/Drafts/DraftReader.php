<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts\Drafts;

use Domain\Documents\Dtos\RetainedDraftView;

interface DraftReader
{
    /**
     * The kept draft as its reader shows it.
     */
    public function draft(string $id): RetainedDraftView;
}
