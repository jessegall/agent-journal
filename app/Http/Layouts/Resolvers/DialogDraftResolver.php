<?php

declare(strict_types=1);

namespace App\Http\Layouts\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\DraftingOffData;
use App\Http\Data\WayData;
use App\Http\Pages\Contracts\DialogDraftProvider;
use App\Http\Pages\Contracts\DialogDraftReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogDraftRequest;
use Illuminate\Contracts\Container\Container;
use Override;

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
        private DomainRegistry $domains,
        private Container $container,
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
     * The address a form is drafted at; null when no domain drafts.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        return $this->reader()->map(static fn (DialogDraftReader $reader): string => $reader->address());
    }

    /**
     * Why no agent can draft now; null while agents can, or when no domain drafts.
     *
     * @return Option<DraftingOffData>
     */
    public function offReason(): Option
    {
        return $this->reader()->flatMap(self::offReasonOf(...));
    }

    /**
     * The card that has an agent draft the dialog; none when no domain drafts.
     *
     * @param  DialogReferenceData  $dialog
     * @return Option<WayData>
     */
    public function wayTo(DialogReferenceData $dialog): Option
    {
        return $this->reader()->map(static fn (DialogDraftReader $reader): WayData => $reader->way($dialog));
    }

    /**
     * Why the reader's agents cannot draft now.
     *
     * @param  DialogDraftReader  $reader
     * @return Option<DraftingOffData>
     */
    private static function offReasonOf(DialogDraftReader $reader): Option
    {
        return $reader->offReason();
    }

    /**
     * What reads the drafts; none when no domain drafts.
     *
     * @return Option<DialogDraftReader>
     */
    private function reader(): Option
    {
        foreach ($this->domains->providing(DialogDraftProvider::class) as $domain) {
            return new Some($this->container->make($domain->dialogDraftReader()));
        }

        return None::create();
    }
}
