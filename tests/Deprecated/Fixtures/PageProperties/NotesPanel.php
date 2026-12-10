<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageProperties;

use App\Deprecated\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Deprecated\Http\Pages\ChildPages\Data\PagePanelData;

/**
 * A plugin panel that adds the open note to the page.
 */
final class NotesPanel implements PagePanel
{
    public static function descriptor(): PagePanelData
    {
        return PagePanelData::from(['key' => 'notes', 'label' => 'Notes', 'component' => 'NotesPanel']);
    }

    public function properties(): array
    {
        return ['openNote' => 'Milk'];
    }
}
