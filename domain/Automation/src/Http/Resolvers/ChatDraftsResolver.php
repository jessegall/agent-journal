<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\AutomationDraftData;
use Domain\Automation\Data\ChatDraftsData;
use Domain\Automation\Http\Support\DraftListItemReader;
use Domain\Automation\Models\AutomationDraft;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Override;

/**
 * Reads the drafts that stand in the chat, for its card.
 *
 * @implements PageResolver<ChatDraftsData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatDraftsResolver implements PageResolver, PlacedResolver
{
    /**
     * How many examples the card shows.
     */
    private const int SHOWN_EXAMPLES = 5;

    public function __construct(
        private ChatRequest $request,
        private CurrentActor $current,
        private DraftListItemReader $items,
        private AutomationDraftReader $drafts,
        private AutomationStartReader $start,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatDraftsData
    {
        $place = $this->place()->toText();

        return ChatDraftsData::from([
            'items' => $this->items->of($this->current->actor(), new Some($place)),
            'drafts' => $this->draftsOfChat(),
            'place' => $place,
            'createHref' => ReaderActionAddress::withoutRecord(
                CreateAutomationDraftCommand::class,
                ReaderActionAddress::STAYING,
            ),
            'examples' => array_slice($this->start->examples(), 0, self::SHOWN_EXAMPLES),
            'examplesHref' => route('automations.new'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }

    /**
     * Each draft with its fields.
     *
     * @return list<AutomationDraftData>
     */
    private function draftsOfChat(): array
    {
        $drafts = [];

        foreach (AutomationDraft::query()->in($this->place())->lastChangedFirst()->get() as $draft) {
            $drafts[] = $this->drafts->dataOf($draft)->inChat();
        }

        return $drafts;
    }
}
