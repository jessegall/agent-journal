<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Questions\Enums\ShownType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A shown record as a card draws it: its name, how it is drawn and where it is opened.
 */
#[TypeScript]
final class ShownCardData extends JournalData
{
    /**
     * @param  string  $name
     * @param  ShownType  $type
     * @param  Option<string>  $href  none for a record that is no longer there
     * @param  Option<int>  $width
     * @param  Option<int>  $height
     */
    public function __construct(
        public readonly string $name,
        public readonly ShownType $type,
        public readonly Option $href,
        public readonly Option $width,
        public readonly Option $height,
    ) {}
}
