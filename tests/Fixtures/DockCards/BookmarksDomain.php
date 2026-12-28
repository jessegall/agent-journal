<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Tags\TagsDomain;
use Override;
use App\Engine\Domains\Attributes\Registers;

/**
 * Supplies a record for tests of features that work with records from any domain.
 */
#[Registers(
    models: [
        'bookmark' => Bookmark::class,
    ],
    commands: [
        CreateBookmarkCommand::class,
    ],
    extensions: [BookmarkCard::class, WaitingBookmarkSource::class],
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
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [ChatDomain::class, CommentsDomain::class, TagsDomain::class],
        );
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
        return [__DIR__.'/routes.php'];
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
