<?php

declare(strict_types=1);

namespace Domain\Autofill;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Http\Pages\Contracts\DialogDraftProvider;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Commands\SettleDraft\SettleDraftCommand;
use Domain\Autofill\Listeners\ReadDrafterReply;
use Domain\Autofill\Models\Draft;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesDomain;

/**
 * The Autofill domain: an agent drafts a creation dialog from a sentence, and the dialog fills with its reply.
 */
final readonly class AutofillDomain implements DialogDraftProvider, Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ChatDomain::class,
            InboxesDomain::class,
        ];
    }

    public function api(): string
    {
        return AutofillApi::class;
    }

    public function commands(): array
    {
        return [
            CreateDraftCommand::class,
            SettleDraftCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [];
    }

    public function listeners(): array
    {
        return [
            MessageCreated::class => [
                ReadDrafterReply::class,
            ],
        ];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'draft' => Draft::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain shows no page in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of();
    }

    public function dialogDraftReader(): string
    {
        return DraftReader::class;
    }

    public function childPages(): array
    {
        return [];
    }
}
