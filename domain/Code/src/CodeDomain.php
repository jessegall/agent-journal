<?php

declare(strict_types=1);

namespace Domain\Code;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Chat\ChatDomain;
use Domain\Code\Http\ChatCodeButton;
use Domain\Code\Http\Menus\ChatCodeMenuExtension;
use Domain\Code\Http\Menus\ProjectCodeMenuExtension;
use Domain\Code\Http\Pages\ChatCodePage;
use Domain\Code\Http\Pages\ProjectCodePage;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Code domain: the files of a project in an editor on the whole screen.
 */
#[Registers(
    extensions: [
        ProjectCodeMenuExtension::class,
        ChatCodeMenuExtension::class,
        ChatCodeButton::class,
    ],
    pages: [
        ProjectCodePage::class,
        ChatCodePage::class,
    ],
)]
final readonly class CodeDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('code.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('code.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class, ProjectsDomain::class],
            optional: [ChatDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
