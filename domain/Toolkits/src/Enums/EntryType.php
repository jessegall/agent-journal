<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a catalogue entry is: a kit that names tools and other kits, a tool that offers programs through one install
 * step, or an install step that puts files into an image.
 */
enum EntryType: string
{
    use ComparesSelf;

    case Toolkit = 'toolkit';
    case Tool = 'tool';
    case Step = 'step';
}
