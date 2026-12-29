<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages\Setup;

use App\Http\Layouts\Setups\ExtensionSetupStepPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\TestExtension\Http\Requests\NotesWritingSetupRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step of the extension's setup about writing notes.
 */
#[TypeScript]
#[PageRequest(NotesWritingSetupRequest::class)]
#[Route('/test-notes/setup/writing', 'test-notes.setup.writing', ['auth', OwnerGuard::class, RecordSetupStep::class])]
final class NotesWritingSetupPage extends ExtensionSetupStepPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'test-notes/Setup';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.setup.writing.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('test_extension.setup.writing.line');
    }
}
