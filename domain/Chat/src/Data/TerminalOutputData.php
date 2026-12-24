<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one line of a terminal printed, read once the viewer opens it.
 */
#[TypeScript]
final class TerminalOutputData extends JournalData
{
    /**
     * @param  string  $key  the key of the line
     * @param  Option<string>  $output
     */
    public function __construct(public readonly string $key, public readonly Option $output) {}

    /**
     * The output of each line the keys name.
     *
     * @param  list<ChatTerminalLineData>  $lines
     * @param  list<string>  $keys
     * @return list<self>
     */
    public static function listOf(array $lines, array $keys): array
    {
        $outputs = [];

        foreach ($lines as $line) {
            if (in_array($line->key, $keys, true)) {
                $outputs[] = new self($line->key, $line->output);
            }
        }

        return $outputs;
    }
}
