<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page above the open one in its path, such as Projects above Cleanup.
 */
#[TypeScript]
final class BreadcrumbData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
    ) {}

    /**
     * The step to the page at the address.
     */
    public static function to(string $label, string $href): self
    {
        return new self($label, $href);
    }
}
