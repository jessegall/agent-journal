<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * A bookmark of the fixture domain: a title, shown as a card in the dock.
 *
 * @property string $id
 * @property string $title
 */
#[Table('fixture_bookmarks')]
final class Bookmark extends RootModel
{
    /**
     * Creates the bookmark.
     */
    public static function create(CreateBookmarkData $data): self
    {
        $bookmark = new self();

        $bookmark->fillFromData($data);

        $bookmark->save();

        $bookmark->raise(new BookmarkCreated($bookmark->id));

        return $bookmark;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookmarkResource
    {
        return BookmarkResource::from($this);
    }
}
