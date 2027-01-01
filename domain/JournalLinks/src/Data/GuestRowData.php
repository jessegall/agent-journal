<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One guest link of a chat as its members see it: who holds it, until when, and how to end it.
 */
#[TypeScript]
final class GuestRowData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  bool  $isJoined
     * @param  bool  $isOnline
     * @param  string  $role
     * @param  string  $until  when the visit ends, or until when somebody may still join
     * @param  PageActionData  $end
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly bool $isJoined,
        public readonly bool $isOnline,
        public readonly string $role,
        public readonly string $until,
        public readonly PageActionData $end,
    ) {}
}
