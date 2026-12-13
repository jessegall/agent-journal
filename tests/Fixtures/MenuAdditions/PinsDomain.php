<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuAdditions;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Http\Menus\Contracts\MenuAdditionProvider;
use Override;

/**
 * A domain that adds Pin to every record's menu and a group to a chat message's.
 */
final readonly class PinsDomain implements Domain, MenuAdditionProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: []);
    }

    #[Override]
    public function api(): string
    {
        return PinsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [];
    }

    #[Override]
    public function mcpTools(): array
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
        return __DIR__.'/migrations';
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
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }

    #[Override]
    public function menuAdditions(): array
    {
        return [
            PinRecordMenuAddition::class,
            PinMessageMenuAddition::class,
        ];
    }
}
