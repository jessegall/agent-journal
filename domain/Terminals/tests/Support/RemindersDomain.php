<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Settings\SettingDeclaration;
use Domain\Core\Agents\AgentsDomain;
use Override;

/**
 * Gives the agents of a test a state of another domain that can refuse their stop.
 */
#[Registers(states: [RemindersRootState::class])]
final readonly class RemindersDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Reminders';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [AgentsDomain::class]);
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return '';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                RemindersRootState::TOOL_USES_BEFORE_REMINDER,
                'Tools before a reminder',
                '',
                50,
                'tools',
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
