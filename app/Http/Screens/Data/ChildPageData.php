<?php

declare(strict_types=1);

namespace App\Http\Screens\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a page sent as what it adds to the page shown becomes whole again: which props the browser keeps, and which it
 * drops, as only the page shown had them.
 */
#[TypeScript]
final class ChildPageData extends JournalData
{
    /**
     * @param  string  $from  the address of the page shown, whose props are kept
     * @param  list<string>  $kept
     * @param  list<string>  $dropped
     */
    public function __construct(
        public readonly string $from,
        public readonly array $kept,
        public readonly array $dropped,
    ) {}

    /**
     * The same, with only the kept props that are not among the names.
     *
     * @param  list<string>  $names
     * @return self
     */
    public function keepingNoneOf(array $names): self
    {
        return new self($this->from, array_values(array_diff($this->kept, $names)), $this->dropped);
    }
}
