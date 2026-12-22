<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\AppContext\BreadcrumbData;
use App\Models\User;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Models\Plugin;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The way back from a page below the page of a plugin, for a viewer who may open those pages: an owner of the journal.
 *
 * @phpstan-require-extends PluginsPageLayout
 */
trait HasPluginSteps
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    /**
     * The list of plugins and the plugin itself; none for anyone who may not open them.
     *
     * @param  Plugin  $plugin
     * @return list<BreadcrumbData>
     */
    private function stepsTo(Plugin $plugin): array
    {
        if (! User::ownsJournal($this->viewer->actor()->actorId())) {
            return [];
        }

        return [
            BreadcrumbData::to(__('plugins.domain.title'), route('plugins.index')),
            BreadcrumbData::to($plugin->displayName(), route('plugins.show', $plugin->id)),
        ];
    }
}
