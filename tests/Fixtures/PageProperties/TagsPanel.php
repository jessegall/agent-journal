<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageProperties;

use App\Deprecated\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Deprecated\Http\Pages\ChildPages\Data\PagePanelData;

/**
 * A second plugin panel that chooses the same prop name as NotesPanel.
 */
final class TagsPanel implements PagePanel
{
    public static function descriptor(): PagePanelData
    {
        return PagePanelData::from(['key' => 'tags', 'label' => 'Tags', 'component' => 'TagsPanel']);
    }

    public function properties(): array
    {
        return ['openNote' => 'Bread'];
    }
}
