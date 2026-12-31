<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One colour: its name, how to draw it and its value in each theme.
 */
#[TypeScript]
final class SystemColourData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $look
     * @param  Option<string>  $usage
     * @param  list<Option<string>>  $values
     */
    public function __construct(
        public readonly string $name,
        public readonly string $look,
        public readonly Option $usage,
        public readonly array $values,
    ) {}
}
