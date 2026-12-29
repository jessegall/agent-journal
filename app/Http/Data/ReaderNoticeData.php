<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\Concerns\HasOfferedAction;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What is wrong with a record and what to do, shown at the top of its page, red for a fault and amber for a warning,
 * with the action that fixes it and the code it is about.
 */
#[TypeScript]
final class ReaderNoticeData extends JournalData
{
    use HasOfferedAction;

    public function __construct(
        public readonly bool $isDanger,
        public readonly string $title,
        public readonly string $text,
        public readonly PageActionData|Optional $action = new Optional(),
        public readonly CodeBlockData|Optional $code = new Optional(),
        public readonly string|Optional $footnote = new Optional(),
    ) {}

    /**
     * A notice of a fault, with the action that fixes it when there is one.
     */
    public static function danger(string $title, string $text, PageActionData|Optional $action): self
    {
        return self::from([
            'isDanger' => true,
            'title' => $title,
            'text' => $text,
            'action' => $action,
        ]);
    }
}
