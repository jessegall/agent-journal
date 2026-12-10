<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Data\SettingsCatalogueData;
use App\Deprecated\Settings\Exceptions\SettingsDocumentInvalid;
use App\Deprecated\Settings\Exceptions\SettingsOwnerUnknown;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Everything one owner's settings hold, for whoever the access policy lets inspect and change settings: the revision,
 * every group and setting in declaration order, defaults, stored values, and which stored values are invalid.
 *
 * @deprecated
 */
interface SettingsCatalogue
{
    /**
     * @throws AuthorizationException
     * @throws SettingsOwnerUnknown
     * @throws SettingsDocumentInvalid
     */
    public function owner(string $owner): SettingsCatalogueData;

    /**
     * Every owner's catalogue in the order the owners are declared, from one read of their records.
     *
     * @return list<SettingsCatalogueData>
     *
     * @throws AuthorizationException
     * @throws SettingsDocumentInvalid
     */
    public function everyOwner(): array;
}
