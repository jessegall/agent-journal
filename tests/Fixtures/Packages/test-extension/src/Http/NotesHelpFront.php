<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Http\Help\Contracts\HelpFrontExtension;
use Override;

/**
 * The first page of the help while the notes are on: about the notes.
 */
final readonly class NotesHelpFront implements HelpFrontExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.help.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function line(): string
    {
        return __('test_extension.help.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjects(): array
    {
        return ['test-extension'];
    }
}
