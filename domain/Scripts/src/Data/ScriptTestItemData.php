<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One case of a test run as the editor shows it: what the script did and what it had to do.
 */
#[TypeScript]
final class ScriptTestItemData extends JournalData
{
    /**
     * @param  string  $trigger
     * @param  string  $situation
     * @param  bool  $hasPassed
     * @param  string  $resultLabel
     * @param  string  $given
     * @param  string  $expected
     * @param  string  $commands  the commands the script would run; empty for none
     * @param  list<int>  $lines  the lines that gave something
     */
    public function __construct(
        public readonly string $trigger,
        public readonly string $situation,
        public readonly bool $hasPassed,
        public readonly string $resultLabel,
        public readonly string $given,
        public readonly string $expected,
        public readonly string $commands,
        public readonly array $lines,
    ) {}

    /**
     * The result in words.
     */
    public static function fromResult(ScriptTestResultData $result): self
    {
        return self::from([
            'trigger' => $result->case->trigger,
            'situation' => $result->case->situation,
            'hasPassed' => $result->hasPassed,
            'resultLabel' => self::resultLabelOf($result),
            'given' => self::givenText($result),
            'expected' => $result->case->expectation(),
            'commands' => implode(', ', $result->commands),
            'lines' => $result->lines,
        ]);
    }

    /**
     * Passed or Failed.
     */
    private static function resultLabelOf(ScriptTestResultData $result): string
    {
        if ($result->hasPassed) {
            return __('scripts.test_item.passed');
        }

        return __('scripts.test_item.failed');
    }

    /**
     * Each line or refusal the script gave, quoted; its outcome when it gave none.
     */
    private static function givenText(ScriptTestResultData $result): string
    {
        if ($result->outputs === []) {
            return $result->outcome->label();
        }

        $quoted = array_map(static fn (string $output): string => "\"{$output}\"", $result->outputs);

        return implode(', ', $quoted);
    }
}
