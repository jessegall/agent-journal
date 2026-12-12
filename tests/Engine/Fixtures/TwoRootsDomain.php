<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;

/**
 * A domain that registers two root states for one actor type, which the state registry refuses.
 */
final readonly class TwoRootsDomain implements Domain
{
    public function requires(): array
    {
        return [];
    }

    public function api(): string
    {
        return TestDomainApi::class;
    }

    public function commands(): array
    {
        return [];
    }

    public function mcpTools(): array
    {
        return [];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return __DIR__;
    }

    public function routes(): array
    {
        return [];
    }

    public function recordTypes(): array
    {
        return [];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [
            BoxRootState::class,
            BoxRootState::class,
        ];
    }

    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    public function pages(): array
    {
        return [];
    }
}
