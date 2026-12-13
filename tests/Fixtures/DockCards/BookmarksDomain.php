<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Http\Pages\Contracts\RecordCardProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Override;

/**
 * A small domain beside the journal's own that adds its own card to the dock: the example for writing one.
 */
final readonly class BookmarksDomain implements Domain, RecordCardProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [AgentsDomain::class], optional: [ChatDomain::class]);
    }

    #[Override]
    public function api(): string
    {
        return BookmarksApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateBookmarkCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            BookmarkCreated::class => [
                DockCreatedBookmark::class,
            ],
        ];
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
        return [
            'bookmark' => Bookmark::class,
        ];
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
    public function recordCards(): array
    {
        return [
            BookmarkCard::class,
        ];
    }
}
