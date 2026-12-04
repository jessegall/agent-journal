<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use Domain\Sequences\Http\Pages\Sequences\Runs\SequenceRunsPage;

/**
 * The sequence runs page, rendered from its page object: the runs list or one run.
 */
final readonly class SequenceRunsController
{
    public const string PAGE = SequenceRunsPage::COMPONENT;

    public function __invoke(): SequenceRunsPage
    {
        return SequenceRunsPage::from();
    }
}
