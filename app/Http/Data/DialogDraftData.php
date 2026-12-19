<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\DialogDraftStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's draft of a creation dialog: the dialog's name, where it stands, the values it gave each field and why it
 * was refused.
 */
#[TypeScript]
final class DialogDraftData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $dialog
     * @param  DialogDraftStatus  $status
     * @param  array<string, string>  $values
     * @param  Option<string>  $refusal
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $dialog,
        public readonly DialogDraftStatus $status,
        public readonly array $values,
        public readonly Option $refusal = new None(),
    ) {}
}
