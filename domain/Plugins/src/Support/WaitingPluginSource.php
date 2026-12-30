<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Plugins\Events\PluginProposalEvent;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Models\PluginRelease;
use Override;

/**
 * The plugins agents propose, for the owners of the journal, who alone decide about them.
 *
 * @extends WaitingQuerySource<PluginProposal>
 */
#[ForRecord(PluginProposal::class)]
#[ReloadSignal(PluginProposalEvent::class)]
final readonly class WaitingPluginSource extends WaitingQuerySource
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return PluginProposal::query()->waiting()->with('release');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        if ($this->owners->includes($viewer->actor)) {
            return $waiting;
        }

        return $waiting->whereKey([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->forActorIds($actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->title(),
            Icon::Plug,
            self::addressOf($record),
            $record->created_at,
            new None(),
            new Some($record->actor_id),
        );
    }

    /**
     * The page of the release, or the list of plugins while nothing of it is loaded.
     */
    private static function addressOf(PluginProposal $proposal): string
    {
        return Option::fromValue($proposal->release)
            ->map(static fn (PluginRelease $release): string => route('plugins.releases.show', [
                $release->plugin_id,
                $release->id,
            ]))
            ->getOrCall(static fn (): string => route('plugins.index'));
    }
}
