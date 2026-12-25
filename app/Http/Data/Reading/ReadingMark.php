<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the contents beside a reading page say of a page at its right end: that it is new for the reader, that somebody is
 * writing it, or that it is still to come.
 */
#[TypeScript]
enum ReadingMark: string
{
    use ComparesSelf;

    case New = 'new';

    case Writing = 'writing';

    case Planned = 'planned';
}
