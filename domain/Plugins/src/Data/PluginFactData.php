<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One fact about a release or a check, such as its commit, with its lines as plain text.
 */
#[TypeScript]
final class PluginFactData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<string>  $lines
     */
    public function __construct(public readonly string $label, public readonly array $lines) {}

    /**
     * The fact when it has any line, in a list to join with others.
     *
     * @param  string  $label
     * @param  iterable<string>  $lines
     * @return list<self>
     */
    public static function listOf(string $label, iterable $lines): array
    {
        $kept = [...$lines];

        if ($kept === []) {
            return [];
        }

        return [new self($label, array_values($kept))];
    }
}
