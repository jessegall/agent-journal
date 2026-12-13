<?php

declare(strict_types=1);

namespace Domain\Autofill;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Http\Pages\Contracts\DialogDraftProvider;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Commands\FillDraft\FillDraftCommand;
use Domain\Autofill\Commands\RefuseDraft\RefuseDraftCommand;
use Domain\Autofill\Listeners\UnfilledDraftRefuser;
use Domain\Autofill\Mcp\Tools\UpdateDraftTool;
use Domain\Autofill\Models\Draft;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Autofill domain: an agent drafts a creation dialog from a sentence, and the dialog fills with its reply.
 */
final readonly class AutofillDomain implements DialogDraftProvider, Domain
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
                ChatDomain::class,
                InboxesDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return AutofillApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateDraftCommand::class,
            FillDraftCommand::class,
            RefuseDraftCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            UpdateDraftTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            DriverRunEnded::class => [
                UnfilledDraftRefuser::class,
            ],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'draft' => Draft::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * The domain shows no page in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }

    #[Override]
    public function dialogDraftReader(): string
    {
        return DraftReader::class;
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}
