<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change of the filters a search offers when it found nothing.
 */
#[TypeScript]
enum SearchOffer: string
{
    case AllWords = 'all-words';
    case AnyWord = 'any-word';
    case WithoutDate = 'without-date';
    case Cleared = 'cleared';
}
