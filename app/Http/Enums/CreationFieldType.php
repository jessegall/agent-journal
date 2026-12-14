<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a field of a creation form is filled: typed, chosen from options, or as a list of entries.
 */
enum CreationFieldType: string
{
    use ComparesSelf;
    case Text = 'text';
    case Multiline = 'multiline';
    case Choice = 'choice';
    case Choices = 'choices';
    case Entries = 'entries';
    case Folder = 'folder';
    case Markdown = 'markdown';
    case Files = 'files';
}
