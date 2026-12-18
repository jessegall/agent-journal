<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Illuminate\Container\Container;
use Override;
use Domain\Projects\Resources\ProjectResource;
use Domain\Profiles\Resources\ProfileResource;

/**
 * The profiles a new terminal chat can start on, as a tab of the start screen; choosing one goes back to the start screen
 * with its program, model and effort.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class ProfileMenu extends StartMenuTab
{
    /**
     * The tab's key, under which the start keeps the profile chosen.
     */
    public const string KEY = 'profiles';

    /**
     * The name of the route that answers the tab.
     */
    public const string ROUTE = 'terminals.menus.profiles';

    /**
     * @param  StartMenuTabFrame  $frame
     * @param  list<TerminalMenuItemData>  $profileItems
     */
    public function __construct(StartMenuTabFrame $frame, public readonly array $profileItems)
    {
        parent::__construct($frame);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('terminals.menus.profile.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function icon(): Icon
    {
        return Icon::IdCard;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function route(): string
    {
        return self::ROUTE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function position(): int
    {
        return 30;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function startLine(ProjectResource $project, Option $choice = new None()): string
    {
        $profiles = Container::getInstance()->make(ProfilesApi::class);

        return $choice
            ->flatMap($profiles->find(...))
            ->map(self::nameOf(...))
            ->getOrElse(__('terminals.menus.profile.none'));
    }

    /**
     * The profile's name.
     */
    private static function nameOf(ProfileResource $profile): string
    {
        return $profile->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabSections(): array
    {
        return [
            Menu::pagedList('profiles', $this->profileItems),
        ];
    }
}
