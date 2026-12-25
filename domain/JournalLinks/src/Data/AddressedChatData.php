<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat or an invite a change of the address is about, or how many there are of other users.
 */
#[TypeScript]
final class AddressedChatData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $journal  the journal it is shared with, or that it is an invite; empty for those of other users
     */
    public function __construct(
        public readonly string $name,
        public readonly string $journal = '',
    ) {}
}
