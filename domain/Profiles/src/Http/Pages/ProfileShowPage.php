<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Illuminate\Http\Request;

/**
 * One profile beside the list. Opening it changes nothing.
 */
final class ProfileShowPage extends ProfilesPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->profileId($request);
    }

    protected function props(Request $request): array
    {
        $profile = $this->profiles->findOrFail($this->profileId($request));

        return ['target' => $profile->asResource()];
    }

    /**
     * The id of the profile in the address.
     */
    private function profileId(Request $request): string
    {
        return (string) $request->route('profile');
    }
}
