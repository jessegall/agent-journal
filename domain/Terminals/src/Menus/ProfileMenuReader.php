<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartSelection;

/**
 * Reads the profiles tab of the start screen: the profiles the Profiles page offers, each with the start screen it leads
 * to when chosen.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileMenuReader
{
    /**
     * The choice of the option that starts without a profile.
     */
    private const string NO_PROFILE = 'none';

    public function __construct(private StartMenuTabReader $tabs, private ProfilesApi $profiles) {}

    /**
     * The profiles tab of the folder's project, with the profile chosen so far marked.
     */
    public function profileMenuOf(Project $project, StartSelection $selection): ProfileMenu
    {
        $frame = $this->tabs->frameOf($project, $selection);
        $profileItems = [$this->noProfileItemOf($selection)];

        foreach ($this->profiles->all() as $profile) {
            $profileItems[] = $this->itemOf($profile, $selection);
        }

        return new ProfileMenu($frame, $profileItems);
    }

    /**
     * The option that starts without a profile and keeps the other choices.
     */
    private function noProfileItemOf(StartSelection $selection): ListPageItemData
    {
        $withoutProfile = $selection->withTabChoice(ProfileMenu::KEY, self::NO_PROFILE);
        $address = $this->tabs->startAddressOf($withoutProfile);

        return ListPageItemData::of(self::NO_PROFILE, __('terminals.menus.profile.none'), Icon::IdCard, $address);
    }

    /**
     * A profile with its program and model, leading to the start screen with them chosen.
     */
    private function itemOf(Profile $profile, StartSelection $selection): ListPageItemData
    {
        $address = $this->tabs->startAddressOf(self::chosen($profile, $selection));
        $option = ListPageItemData::of($profile->id, $profile->name, Icon::IdCard, $address);
        $isCurrent = $selection->tabChoice(ProfileMenu::KEY)->select($profile->id)->isDefined();

        if ($isCurrent) {
            return $option->withLine(__('terminals.menus.profile.current'));
        }

        return $option->withLine("{$profile->program->label()} · {$profile->model}");
    }

    /**
     * The start's choices with the profile and what it runs on; the account stays only while the program does.
     */
    private static function chosen(Profile $profile, StartSelection $selection): StartSelection
    {
        $program = $profile->program->key();
        $isSameProgram = $selection->program === $program;
        $account = $isSameProgram ? $selection->account : '';

        return $selection
            ->with('program', $program)
            ->with('account', $account)
            ->with('model', $profile->model)
            ->with('effort', $profile->effort)
            ->withTabChoice(ProfileMenu::KEY, $profile->id);
    }
}
