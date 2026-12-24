<?php

declare(strict_types=1);

namespace App\Engine\Health\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One fact of a cause, such as the agent a command belongs to.
 */
#[TypeScript]
final class HealthFactData extends JournalData
{
    public function __construct(public readonly string $label, public readonly string $value) {}

    /**
     * The fact with the label.
     */
    public static function ofPair(string $label, string $value): self
    {
        return new self($label, $value);
    }
}
