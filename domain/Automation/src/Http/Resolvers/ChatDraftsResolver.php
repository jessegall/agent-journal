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
use Illuminate\Database\Eloquent\Collection;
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
        $viewer = $this->current->actor();
        $drafts = $this->items->draftsFor($viewer, new Some($place));

        return ChatDraftsData::from([
            'items' => $this->items->itemsOf($viewer, $drafts),
            'drafts' => $this->fieldsOf($drafts),
            'place' => $place,
            'createHref' => ReaderActionAddress::withoutRecord(
                CreateAutomationDraftCommand::class,
                ReaderActionAddress::STAYING,
            ),
            'examples' => $this->start->firstExamples(self::SHOWN_EXAMPLES),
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
     * @param  Collection<int, AutomationDraft>  $drafts
     * @return list<AutomationDraftData>
     */
    private function fieldsOf(Collection $drafts): array
    {
        $found = array_values($this->drafts->findEach($drafts));

        return array_map(static fn (AutomationDraftData $draft): AutomationDraftData => $draft->inChat(), $found);
    }
}
