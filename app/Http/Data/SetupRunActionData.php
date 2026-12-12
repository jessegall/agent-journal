<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One action of a setup in the setups list: visit a stage, or post a change to the run.
 */
#[TypeScript]
final class SetupRunActionData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly string|null $change = null,
    ) {}

    /**
     * An action that opens a stage of the setup.
     */
    public static function visit(string $label, string $href): self
    {
        return new self($label, $href);
    }

    /**
     * An action that posts a change to the setup's run.
     */
    public static function change(string $label, string $href, string $change): self
    {
        return new self($label, $href, $change);
    }
}
