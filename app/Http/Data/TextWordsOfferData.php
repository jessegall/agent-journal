<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button for chosen words in a text: the component of its domain that draws it. A domain extends it with the values
 * its component needs.
 */
#[TypeScript]
class TextWordsOfferData extends JournalData
{
    public function __construct(public readonly PageComponentData $component) {}
}
