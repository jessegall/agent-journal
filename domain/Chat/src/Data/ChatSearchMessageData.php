<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message shown under a journal search: who wrote it and when, the text around the words, and where it opens.
 */
#[TypeScript]
final class ChatSearchMessageData extends JournalData
{
    /**
     * @param  string  $writer
     * @param  string  $at
     * @param  Option<string>  $line  none for a line with an access key in it
     * @param  string  $href
     */
    public function __construct(
        public readonly string $writer,
        public readonly string $at,
        public readonly Option $line,
        public readonly string $href,
    ) {}
}
