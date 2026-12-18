<?php

declare(strict_types=1);

namespace App\Http\Actions\Dto;

use App\Enums\Icon;

/**
 * The safe words and icon a line of an action shows.
 */
final readonly class MarkPreview
{
    public function __construct(public string $title, public Icon $icon) {}
}
