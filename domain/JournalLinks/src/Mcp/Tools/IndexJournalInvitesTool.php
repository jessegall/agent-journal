<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\Attributes\UseWords;
use App\Mcp\IndexTool;
use Domain\JournalLinks\Data\JournalInviteItemData;
use Domain\JournalLinks\Mcp\JournalInviteListFilter;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<JournalInvite>
 */
#[Name('journal_invites_index')]
#[UseWords('journal-links.mcp.index.done')]
#[Description('journal-links.mcp.index.description')]
final class IndexJournalInvitesTool extends IndexTool
{
    protected bool $isNumbered = false;

    public function __construct(private readonly CurrentActor $current) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        return JournalInvite::query()->forActor($this->current->actor())->newestFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return JournalInviteItemData::from($record)->toArray();
    }

    #[Override]
    protected function filterType(): string
    {
        return JournalInviteListFilter::class;
    }
}
