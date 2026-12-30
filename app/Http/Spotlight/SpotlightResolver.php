<?php

declare(strict_types=1);

namespace App\Http\Spotlight;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Http\Actions\PageActionAccess;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Sources\JournalMenuSpotlight;
use App\Http\Spotlight\Sources\OwnerSpotlight;
use App\Http\Spotlight\Sources\PageSpotlight;
use App\Http\Spotlight\Sources\ProcessSpotlight;
use App\Http\Spotlight\Sources\SettingSpotlight;
use Override;

/**
 * Every line of the Spotlight that is there before anybody searches: the pages, the settings, then the actions.
 *
 * @implements PageResolver<list<SpotlightItemData>>
 */
final readonly class SpotlightResolver implements PageResolver
{
    public function __construct(
        private PageSpotlight $pages,
        private SettingSpotlight $settings,
        private JournalMenuSpotlight $menu,
        private ProcessSpotlight $processes,
        private OwnerSpotlight $owners,
        private PageActionAccess $access,
        private CurrentActor $current,
        private Journal $journal,
    ) {}

    /**
     * The lines of the journal itself and of the domains, each with only the actions the user may take.
     *
     * @return list<SpotlightItemData>
     */
    #[Override]
    public function resolve(): array
    {
        $added = [];

        foreach ($this->journal->extensions()->implementing(SpotlightSource::class)->make() as $source) {
            array_push($added, ...$source->items());
        }

        return $this->offeredOf([
            ...$this->pages->items(),
            ...$this->settings->items(),
            ...$added,
            ...$this->processes->items(),
            ...$this->owners->items(),
            ...$this->menu->items(),
        ]);
    }

    /**
     * The lines whose actions the user may take; a line that asks which keeps only the choices the user may take.
     *
     * @param  list<SpotlightItemData>  $lines
     * @return list<SpotlightItemData>
     */
    private function offeredOf(array $lines): array
    {
        $viewer = $this->current->actor();
        $offers = $this->access->allows(?, $viewer);
        $offered = [];

        foreach ($lines as $line) {
            foreach ($line->item->offering($offers) as $item) {
                $offered[] = $line->withItem($item);
            }
        }

        return $offered;
    }
}
