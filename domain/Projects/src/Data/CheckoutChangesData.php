<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files an agent changed in its checkout since the last commit, by their paths in it.
 */
#[TypeScript]
final class CheckoutChangesData extends JournalData
{
    /**
     * @param  string  $checkoutId
     * @param  list<string>  $files
     * @param  string  $notice  what stands in place of the files while there are none
     */
    public function __construct(
        #[Ulid]
        public readonly string $checkoutId,
        public readonly array $files,
        public readonly string $notice,
    ) {}
}
