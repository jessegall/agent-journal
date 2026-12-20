<?php

declare(strict_types=1);

namespace Domain\Autofill;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Listeners\UnfilledDraftRefuser;
use Domain\Autofill\Mcp\Tools\UpdateDraftTool;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Support\DraftReader;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Autofill domain: an agent drafts a creation dialog from a sentence, and the dialog fills with its reply.
 */
#[Registers(
    models: ['draft' => Draft::class],
    commands: [CreateDraftCommand::class, UpdateDraftCommand::class],
    tools: [UpdateDraftTool::class],
    extensions: [DraftReader::class],
)]
final readonly class AutofillDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('autofill.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('autofill.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, ChatDomain::class, InboxesDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [DriverRunEnded::class => [UnfilledDraftRefuser::class]];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
