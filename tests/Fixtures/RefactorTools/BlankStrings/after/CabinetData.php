<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Engine\Options\Option;
use App\Engine\Options\None;

/**
 * A cabinet as the frontend reads it: a #[Present] note, left for a hand fix, and a label nothing reads as a text,
 * which becomes an Option.
 */
#[TypeScript]
final class CabinetData extends Data
{
    /**
     * @param  Option<string>  $label
     */
    public function __construct(
        #[Present]
        public readonly string $note = '',
        public readonly Option $label = new None(),
    ) {}
}
