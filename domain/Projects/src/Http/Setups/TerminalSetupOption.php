<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Setups;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Support\NetworkVisit;
use Domain\Chat\ChatDomain;
use Domain\Projects\Contracts\SetupOption;
use Domain\Projects\Http\Dialogs\TerminalProjectDialog;
use Override;

/**
 * Connecting a project from the user's own terminal, in the add project dialog; the setup has its own step for it. The
 * home network opens only the pages of the journal, so a folder cannot be linked from there.
 */
#[Dialog(TerminalProjectDialog::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class TerminalSetupOption extends SetupOption
{
    public function __construct(private NetworkVisit $visit)
    {
        parent::__construct(Icon::Terminal);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOffered(): bool
    {
        return ! $this->visit->isFromNetwork();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInDocker(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choice(): string
    {
        return 'terminal';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setupRoute(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialog(): DialogReferenceData
    {
        return DialogReferenceData::to(TerminalProjectDialog::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('projects.setups.terminal_option.option.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('projects.setups.terminal_option.option.line');
    }
}
