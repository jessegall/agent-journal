<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageProperties;

use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\PagePropertySet;
use App\Http\Pages\PageObject;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A page whose panels add their props to its declared one.
 */
final class NotesPage extends PageObject
{
    public const string PANELS = 'notes-page';

    public function __construct(
        public readonly string $heading,
        #[Hidden]
        public readonly ChildPageRegistry $children,
    ) {}

    public function component(): string
    {
        return 'notes/Show';
    }

    protected function contributePageProperties(PagePropertySet $fields): void
    {
        $this->children->contributePanelProperties(self::PANELS, $fields);
    }
}
