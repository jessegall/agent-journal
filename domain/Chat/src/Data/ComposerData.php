<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the message field needs besides the chat it writes in.
 */
#[TypeScript]
final class ComposerData extends JournalData
{
    /**
     * @param  string  $keyPattern  what an access key looks like, which no message may hold
     * @param  array<string, string>  $names  what each text the button put in a message is shown as, by that text
     * @param  Option<PageComponentData>  $insertion  the button that puts a text in the message
     */
    public function __construct(
        public readonly string $keyPattern,
        public readonly array $names,
        public readonly Option $insertion,
    ) {}
}
