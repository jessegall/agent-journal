<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button beside words in a chat: the component of its domain that draws it. A domain extends it with the values its
 * component needs.
 */
#[TypeScript]
class WordsOfferData extends JournalData
{
    public function __construct(public readonly PageComponentData $component) {}
}
