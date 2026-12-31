<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptAgents;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * Keeps some agents and their chats for good, as an extension would, with a guard on what a page runs.
 */
#[Registers(extensions: [KeptAgentGuard::class])]
final readonly class KeptAgentsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Kept agents';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [AgentsDomain::class, InboxesDomain::class]);
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return __DIR__.'/database';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
