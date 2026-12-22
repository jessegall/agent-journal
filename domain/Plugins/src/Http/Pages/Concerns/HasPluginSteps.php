<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\AppContext\BreadcrumbData;
use App\Models\User;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Models\Plugin;
use Illuminate\Container\Container;

/**
 * The way back from a page below the page of a plugin, for a viewer who may open those pages: an owner of the journal.
 *
 * @phpstan-require-extends PluginsPageLayout
 */
trait HasPluginSteps
{
    /**
     * The list of plugins and the plugin itself; none for anyone who may not open them.
     *
     * @return list<BreadcrumbData>
     */
    private function stepsTo(Plugin $plugin): array
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        if (! User::ownsJournal($viewer->actorId())) {
            return [];
        }

        return [
            BreadcrumbData::to(__('plugins.domain.title'), route('plugins.index')),
            BreadcrumbData::to($plugin->displayName(), route('plugins.show', $plugin->id)),
        ];
    }
}
