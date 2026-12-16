<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Override;

/**
 * A domain that registers two root states for one actor type, which the state registry refuses.
 */
final readonly class TwoRootsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Two roots';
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
    public function api(): string
    {
        return TestDomainApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [];
    }

    #[Override]
    public function tools(): array
    {
        return [];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return __DIR__;
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [
            BoxRootState::class,
            BoxRootState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
