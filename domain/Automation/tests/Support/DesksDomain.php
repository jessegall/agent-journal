<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Override;
use Tests\Fixtures\DockCards\Bookmark;

/**
 * A domain whose records automations can stand in.
 */
#[Registers(models: ['bookmark' => Bookmark::class], extensions: [
    DeskAccess::class,
    NotifyTeam::class,
    WriteNote::class,
    DeskCalledSource::class,
    DeskCheckRunner::class,
])]
final readonly class DesksDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Desks';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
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
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
