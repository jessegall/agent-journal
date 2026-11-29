<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Data;

use App\Web\Creation\Buildable;
use App\Navigation\Contracts\PresentsLayout;
use App\Support\Layout\DeclaredLayoutData;
use Spatie\LaravelData\Data;

/**
 * The notes the calling actor may see, by their text.
 */
final class NotesPageData extends Data implements PresentsLayout
{
    /** @use Buildable<NotesPageDataFields> */
    use Buildable;

    protected const string FIELDS = NotesPageDataFields::class;

    /**
     * @param  list<string>  $texts
     */
    public function __construct(
        public readonly array $texts,
    ) {}

    public function layout(): DeclaredLayoutData
    {
        return NotesLayout::of('notes', $this->texts);
    }
}
