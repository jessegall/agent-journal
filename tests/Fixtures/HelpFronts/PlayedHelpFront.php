<?php

declare(strict_types=1);

namespace Tests\Fixtures\HelpFronts;

use App\Http\Help\Contracts\HelpFrontExtension;
use Override;

/**
 * A first page of the help with one subject on it, as an extension fills it.
 */
final readonly class PlayedHelpFront implements HelpFrontExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return 'Our own help';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function line(): string
    {
        return 'What our team built.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjects(): array
    {
        return ['automation'];
    }
}
