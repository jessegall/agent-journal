<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * Says which agents of a test may use Docker, as the domain with their permissions does.
 */
#[Registers(extensions: [ChosenDockerAccess::class])]
final readonly class DockerPermitsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Docker permits';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ProjectsDomain::class]);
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
