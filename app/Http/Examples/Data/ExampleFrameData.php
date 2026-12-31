<?php

declare(strict_types=1);

namespace App\Http\Examples\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Examples\Contracts\UsableExample;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the bar above an example needs: the address of the page itself, and the dialog that takes the example over.
 */
#[TypeScript]
final class ExampleFrameData extends JournalData
{
    /**
     * @param  string  $closeHref
     * @param  Option<DialogReferenceData>  $useDialog  none for an example that is only to look at
     */
    public function __construct(
        public readonly string $closeHref,
        public readonly Option $useDialog = new None(),
    ) {}

    /**
     * The bar of the example, over the page at the address.
     */
    public static function around(PageExample $example, string $closeHref): self
    {
        if ($example instanceof UsableExample) {
            return new self($closeHref, new Some($example->useDialog()));
        }

        return new self($closeHref);
    }
}
