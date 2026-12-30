<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The field a link to an extension is pasted in, with its words and where the link is sent.
 */
#[TypeScript]
final class ExtensionFieldData extends JournalData
{
    /**
     * @param  string  $fetchUrl
     * @param  string  $stopUrl
     * @param  string  $stopLabel
     * @param  string  $placeholder
     * @param  string  $fieldLabel
     * @param  string  $reviewLabel
     * @param  string  $againLabel
     * @param  string  $likeLabel
     * @param  list<string>  $examples
     */
    public function __construct(
        public readonly string $fetchUrl,
        public readonly string $stopUrl,
        public readonly string $stopLabel,
        public readonly string $placeholder,
        public readonly string $fieldLabel,
        public readonly string $reviewLabel,
        public readonly string $againLabel,
        public readonly string $likeLabel,
        public readonly array $examples,
    ) {}
}
