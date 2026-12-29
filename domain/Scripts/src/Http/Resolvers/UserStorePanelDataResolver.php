<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Support\ViewerTimeZone;
use Override;

/**
 * What scripts keep for the signed-in user, for the Store panel of the settings, each with the script behind it.
 */
final readonly class UserStorePanelDataResolver extends ActorStorePanelDataResolver
{
    public function __construct(private CurrentActor $current, ViewerTimeZone $zone)
    {
        parent::__construct($zone);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actorId(): string
    {
        return $this->current->actor()->actorId();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('scripts.user_store_panel.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyLine(): string
    {
        return __('scripts.user_store_panel.empty_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function clearQuestion(): string
    {
        return __('scripts.user_store_panel.clear_question');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function clearHref(): string
    {
        return route('settings.store.clear');
    }
}
