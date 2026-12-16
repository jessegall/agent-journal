<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;

/**
 * How a page shows a kind of action in its history: its stable key, the moment its line is written, and its safe words.
 */
interface ActionMark
{
    /**
     * The action's stable key, such as the name of its command.
     */
    public function key(): string;

    /**
     * When the action's line is written, such as at the request.
     */
    public function step(): MarkStep;

    /**
     * The words and icon the action's line shows.
     */
    public function preview(): MarkPreview;
}
