<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Tags\Attributes\TakesTags;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * A titled record that tests can comment on, tag, dock or mention.
 *
 * @property string $id
 * @property int $number
 * @property string $title
 * @property bool $is_hidden
 * @property ClearableOption<string> $actor_id
 * @property ClearableOption<string> $note
 */
#[Table('fixture_bookmarks')]
#[SequenceNumber('number')]
#[ReloadSignal(BookmarkEvent::class)]
#[TakesComments]
#[TakesTags('bookmarks.index', 'Bookmarks', '{1} :count bookmark|[2,*] :count bookmarks')]
#[Mentionable(['bookmark'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
final class Bookmark extends RootModel implements AddressedRecord, ListedRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;

    /**
     * Creates the bookmark of whoever makes it.
     *
     * @param  CreateBookmarkData  $data
     * @param  Option<Actor>  $owner
     * @return self
     */
    public static function create(CreateBookmarkData $data, Option $owner): self
    {
        $bookmark = new self();

        $bookmark->fillFromData($data);

        foreach ($owner as $actor) {
            $bookmark->setActor($actor);
        }

        $bookmark->save();

        $bookmark->raise(new BookmarkCreated($bookmark->id));

        return $bookmark;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'actor_id' => ClearableOption::class,
            'note' => ClearableOption::class,
        ];
    }

    /**
     * Removes the bookmark from lists without deleting it.
     */
    public function hide(): void
    {
        $this->is_hidden = true;
        $this->save();
    }

    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        return static::query()->where('is_hidden', false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookmarkResource
    {
        return BookmarkResource::from($this);
    }

    #[Override]
    public function address(): string
    {
        return route('bookmarks.show', $this->id);
    }

    #[Override]
    public function openLabel(): string
    {
        return 'Open bookmark';
    }

    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ListPageItemData::atRoute($this->id, $this->title, Icon::Note, 'bookmarks.show');
    }

    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'bookmarks.show', $this->title);
    }
}
