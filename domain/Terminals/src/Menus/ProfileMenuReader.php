<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuTarget;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartSelection;

/**
 * Reads the profiles tab of the start screen: the profiles the Profiles page offers, each with the start screen it leads
 * to when chosen.
 */
final readonly class ProfileMenuReader
{
    /**
     * The choice of the option that starts without a profile.
     */
    private const string NO_PROFILE = 'none';

    /**
     * The most profiles the tab lists.
     */
    private const int PROFILE_LIMIT = 100;

    public function __construct(private StartMenuTabReader $tabs, private ProfilesApi $profiles) {}

    /**
     * The profiles tab of the folder's project, with the profile chosen so far marked.
     */
    public function profileMenuOf(ProjectContract $project, StartSelection $selection): ProfileMenu
    {
        $frame = $this->tabs->frameOf($project, $selection);
        $profileItems = [$this->noProfileItemOf($selection)];

        foreach ($this->profiles->findMany(ProfileFilters::all()->limit(self::PROFILE_LIMIT)) as $profile) {
            $profileItems[] = $this->itemOf($profile, $selection);
        }

        return new ProfileMenu($frame, $profileItems);
    }

    /**
     * The option that starts without a profile and keeps the other choices.
     */
    private function noProfileItemOf(StartSelection $selection): TerminalMenuItemData
    {
        $withoutProfile = $selection->with([
            'tabChoices' => [
                ...$selection->tabChoices,
                ProfileMenu::KEY => self::NO_PROFILE,
            ],
        ]);

        $address = $this->tabs->startAddressOf($withoutProfile);
        $start = MenuAction::fetchMenu($address, target: MenuTarget::First);

        return TerminalMenuItemData::of(self::NO_PROFILE, __('terminals.menus.profile.none'))->onSelect($start);
    }

    /**
     * A profile with its description, or else its driver and model, leading to the start screen with them chosen.
     */
    private function itemOf(ProfileContract $profile, StartSelection $selection): TerminalMenuItemData
    {
        $address = $this->tabs->startAddressOf(self::chosen($profile, $selection));
        $start = MenuAction::fetchMenu($address, target: MenuTarget::First);
        $option = TerminalMenuItemData::of($profile->id, $profile->name)->onSelect($start);
        $isCurrent = $selection->tabChoice(ProfileMenu::KEY)->select($profile->id)->isDefined();

        if ($isCurrent) {
            return $option->withLine(__('terminals.menus.profile.current'));
        }

        $runsOn = "{$profile->driver->label()} · {$profile->model}";

        return $option->withLine($profile->description->getOrElse($runsOn));
    }

    /**
     * The start's choices with the profile and what it runs on; the account stays only while the driver does.
     */
    private static function chosen(ProfileContract $profile, StartSelection $selection): StartSelection
    {
        $driver = $profile->driver->key();
        $isSameDriver = $selection->driver->select($driver)->isDefined();
        $account = $isSameDriver ? $selection->account : new None();

        return $selection->with([
            'driver' => $driver,
            'account' => $account,
            'model' => $profile->model,
            'effort' => $profile->effort,
            'tabChoices' => [
                ...$selection->tabChoices,
                ProfileMenu::KEY => $profile->id,
            ],
        ]);
    }
}
