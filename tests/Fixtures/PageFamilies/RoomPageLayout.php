<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Screens\Contracts\RootPageLayout;

/**
 * A room with its floors, which stands on its own although it draws the list of notes too.
 */
abstract class RoomPageLayout extends NotesLayout implements RootPageLayout {}
