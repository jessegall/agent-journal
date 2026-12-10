<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Installation\InstallationCommand;
use App\Settings\Policies\SettingPolicy;

/**
 * Requests a factory reset that keeps the signed-in account.
 *
 * @extends InstallationCommand<null>
 */
#[Authorize(SettingPolicy::class, AccessType::Update)]
final readonly class FactoryResetCommand extends InstallationCommand {}
