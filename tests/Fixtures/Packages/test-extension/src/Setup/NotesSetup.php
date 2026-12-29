<?php

declare(strict_types=1);

namespace Domain\TestExtension\Setup;

use App\Engine\Setups\Contracts\SetupSource;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Dto\SetupStage;
use Override;

/**
 * The two steps an owner goes through after installing the extension.
 */
final readonly class NotesSetup implements SetupSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setup(): Setup
    {
        $stages = [SetupStage::at('test-notes.setup.writing'), SetupStage::at('test-notes.setup.reading')];

        return Setup::ofExtension('test-extension', __('test_extension.domain.title'), $stages);
    }
}
