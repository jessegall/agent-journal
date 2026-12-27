<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\SettingsSection;
use Domain\Terminals\Policies\MachinePolicy;
use Override;

/**
 * Adds Machines to the settings of users who can connect a machine.
 */
final readonly class MachinesSection implements SettingsSection
{
    public const string ROUTE = 'settings.machines';

    public function __construct(private CurrentActor $current, private MachinePolicy $access) {}

    #[Override]
    public function routeName(): string
    {
        return self::ROUTE;
    }

    #[Override]
    public function label(): string
    {
        return __('terminals.machines.title');
    }

    #[Override]
    public function isShown(): bool
    {
        return $this->current->acting()->filter($this->access->create(...))->isDefined();
    }

    #[Override]
    public function needsUser(): bool
    {
        return false;
    }
}
