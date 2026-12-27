<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a conversation shows of a record where it came up: the component of its domain that draws it, and its subject;
 * those with the same subject that follow each other are drawn together. A domain extends it with the values its
 * component draws.
 */
#[TypeScript]
class RecordMomentData extends JournalData
{
    /**
     * @param  PageComponentData  $component
     * @param  string  $about  the reference of the record it is about, such as the document a comment is on
     * @param  string  $label
     */
    public function __construct(
        public readonly PageComponentData $component,
        public readonly string $about,
        public readonly string $label,
    ) {}
}
