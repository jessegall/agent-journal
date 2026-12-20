<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Override;
use App\Engine\Domains\Attributes\Registers;

/**
 * A small domain beside the journal's own that adds its own card to the dock: the example for writing one.
 */
#[Registers(
    models: [
        'bookmark' => Bookmark::class,
    ],
    commands: [
        CreateBookmarkCommand::class,
    ],
    extensions: [BookmarkCard::class],
)]
final readonly class BookmarksDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return 'Bookmarks';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [AgentsDomain::class], optional: [ChatDomain::class]);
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
