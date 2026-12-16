<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkMoment;

/**
 * How the chat shows a kind of action: its stable key, the moment its line is written, and its safe words.
 */
interface ActionMark
{
    /**
     * The action's stable key, such as task.
     */
    public function key(): string;

    /**
     * When the chat writes the action's line, such as at the request.
     */
    public function moment(): MarkMoment;

    /**
     * The words and icon the action's line shows.
     */
    public function preview(): MarkPreview;
}
