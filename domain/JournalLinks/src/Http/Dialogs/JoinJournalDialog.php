<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\JournalLinks\Data\JoinJournalContentData;
use Override;

/**
 * Joins another journal with the link of its invite.
 */
#[DialogComponent('components/dialog/JoinJournalDialog')]
final readonly class JoinJournalDialog implements PageDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): JoinJournalContentData
    {
        return JoinJournalContentData::from(['title' => __('journal-links.frontend.join.title')]);
    }
}
