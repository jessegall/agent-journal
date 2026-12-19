<?php

declare(strict_types=1);

namespace Tests\Fixtures\ContextualData;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;

/**
 * A note that carries the mark of its menu as every contextual value does.
 */
final class MarkedNoteData extends JournalData implements Contextual
{
    /**
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(public readonly Option $contextMenu) {}
}
