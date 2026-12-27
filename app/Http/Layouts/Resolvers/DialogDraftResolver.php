<?php

declare(strict_types=1);

namespace App\Http\Layouts\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\WayData;
use App\Http\Pages\Contracts\DialogDraftEvent;
use App\Http\Pages\Contracts\DialogDraftReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogDraftRequest;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The signed-in actor's newest draft of a creation dialog, read from the domain that drafts them; none while no domain
 * does.
 *
 * @implements PageResolver<Option<DialogDraftData>>
 */
final readonly class DialogDraftResolver implements PageResolver
{
    /**
     * The name of the draft's id in the address of a page.
     */
    public const string DRAFT = 'draft';

    public function __construct(
        private Journal $journal,
        private CurrentActor $current,
        private DialogDraftRequest $request,
    ) {}

    /**
     * The draft the page's address names, or none; an address that names no draft reads nothing.
     *
     * @return Option<DialogDraftData>
     */
    #[Override]
    public function resolve(): Option
    {
        $id = $this->request->draftId();

        if (Option::fromValue($id)->isEmpty()) {
            return new None();
        }

        return $this->reader()
            ->flatMap(fn (DialogDraftReader $reader): Option => $reader->find($this->current->actor(), $id));
    }

    /**
     * The events that change the draft; none for an address that names no draft.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        if (Option::fromValue($this->request->draftId())->isEmpty()) {
            return [];
        }

        return [DialogDraftEvent::class];
    }

    /**
     * The address a form is drafted at; none when no domain drafts or no agent can now.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        return $this->availableReader()->map(static fn (DialogDraftReader $reader): string => $reader->address());
    }

    /**
     * The card that has an agent draft the dialog; none when no agent can draft now.
     *
     * @param  DialogReferenceData  $dialog
     * @return Option<WayData>
     */
    public function wayTo(DialogReferenceData $dialog): Option
    {
        return $this->availableReader()->map(static fn (DialogDraftReader $reader): WayData => $reader->way($dialog));
    }

    /**
     * The card that has an agent draft the dialog of the primary action; none for an action that is not drafted.
     *
     * @param  PageActionSetData  $actions
     * @return Option<WayData>
     */
    public function wayOf(PageActionSetData $actions): Option
    {
        $primary = $actions->primary;

        if ($primary instanceof Optional || ! $primary->isDrafted) {
            return new None();
        }

        return $primary->dialog->flatMap($this->wayTo(...));
    }

    /**
     * The forms, each with the address an agent drafts it at.
     *
     * @param  list<CreationFormData>  $forms
     * @return list<CreationFormData>
     */
    public function drafted(array $forms): array
    {
        $address = $this->address();

        return array_map(static fn (CreationFormData $form): CreationFormData => $form->draftedAt($address), $forms);
    }

    /**
     * What reads the drafts while an agent can make one.
     *
     * @return Option<DialogDraftReader>
     */
    private function availableReader(): Option
    {
        return $this->reader()->filter(static fn (DialogDraftReader $reader): bool => $reader->canDraft());
    }

    /**
     * What reads the drafts; none when no domain drafts.
     *
     * @return Option<DialogDraftReader>
     */
    private function reader(): Option
    {
        return Option::fromArraysValue($this->journal->extensions()->implementing(DialogDraftReader::class)->make(), 0);
    }
}
