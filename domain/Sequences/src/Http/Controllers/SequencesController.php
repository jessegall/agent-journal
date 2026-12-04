<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use Domain\Sequences\Http\Pages\Sequences\SequencesPage;

/**
 * The Sequences page, rendered from its page object: the list with nothing chosen, a sequence, or the editor of a new
 * sequence or of a sequence's steps.
 */
final readonly class SequencesController
{
    public const string PAGE = SequencesPage::COMPONENT;

    public function __invoke(): SequencesPage
    {
        return SequencesPage::from();
    }
}
