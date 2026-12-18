<?php

declare(strict_types=1);

namespace Domain\Autofill;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Contracts\DialogDraftProvider;
use App\Http\Pages\Enums\MarkStep;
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
final readonly class AutofillDomain implements ActionMarkProvider, DialogDraftProvider, Domain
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
            UpdateDraftCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('autofill.mark.request'), Icon::Records);

        return [
            new ActionDefinition('autofill', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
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
}
