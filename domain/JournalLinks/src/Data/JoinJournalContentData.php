<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the dialog that joins another journal opens with. The rest comes once a link is pasted.
 */
#[TypeScript]
final class JoinJournalContentData extends JournalData
{
    public function __construct(public readonly string $title) {}
}
