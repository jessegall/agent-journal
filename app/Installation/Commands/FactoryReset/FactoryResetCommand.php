<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Installation\InstallationCommand;
use App\Settings\Policies\SettingPolicy;

/**
 * Asks the updater to reset the installation as new: every service, volume and record goes, and the newest commit is
 * installed again. The owner confirms it by typing the confirmation sentence.
 *
 * @extends InstallationCommand<null>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class FactoryResetCommand extends InstallationCommand
{
    /**
     * The sentence the owner types to confirm the reset.
     */
    public const string CONFIRMATION = 'factory reset the journal';

    public function __construct(public string $typedConfirmation) {}
}
