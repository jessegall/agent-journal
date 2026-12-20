<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuExtensions;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Override;
use App\Engine\Domains\Attributes\Registers;

/**
 * A domain that adds Pin to every record's menu and a group to a chat message's.
 */
#[Registers(extensions: [PinRecordMenuExtension::class, PinMessageMenuExtension::class])]
final readonly class PinsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Pins';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: []);
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return __DIR__.'/migrations';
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
