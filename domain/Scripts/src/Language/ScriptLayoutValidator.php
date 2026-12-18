<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Nodes\GlobalScopeNode;
use Domain\Scripts\Nodes\LocalScopeNode;
use Domain\Scripts\Nodes\UseNode;

/**
 * Validates the order of a script and the blank lines between its sections: the USE lines together at the top, then one
 * GLOBAL SCOPE, then the blocks, each LOCAL SCOPE directly above its ON, and one blank line between two sections.
 */
final readonly class ScriptLayoutValidator
{
    /**
     * The section of a script the USE lines make.
     */
    private const int USES = 0;

    /**
     * The section of a script the GLOBAL SCOPE makes.
     */
    private const int GLOBAL_SCOPE = 1;

    /**
     * The section of a script the stores make, and any line a later phase adds.
     */
    private const int STORE_LINES = 2;

    /**
     * The section of a script the blocks make, each with the LOCAL SCOPE above it.
     */
    private const int BLOCKS = 3;

    /**
     * @var list<string>
     */
    private array $textLines;

    public function __construct(private ParsedScript $script)
    {
        $this->textLines = explode("\n", $script->text);
    }

    /**
     * Every fault of the order and the blank lines, at the line of the section it is about.
     *
     * @return list<ScriptSyntaxError>
     */
    public function problems(): array
    {
        $items = $this->script->items();
        $problems = [];

        foreach ($items as $index => $item) {
            $next = Option::fromValue($items[$index + 1] ?? null);

            $problems = [
                ...$problems,
                ...$this->problemsBetween($item, $next),
            ];
        }

        $fix = ScriptFix::format($this->script->text);

        return array_map(static fn (ScriptSyntaxError $problem): ScriptSyntaxError => $problem->withFix($fix), $problems);
    }

    /**
     * The faults between one section and the section under it; none at the end, unless a LOCAL SCOPE stands there.
     *
     * @param  ScriptNode  $item
     * @param  Option<ScriptNode>  $next
     * @return list<ScriptSyntaxError>
     */
    private function problemsBetween(ScriptNode $item, Option $next = new None()): array
    {
        if ($item instanceof LocalScopeNode) {
            return $this->localScopeProblems($item, $next);
        }

        foreach ($next as $following) {
            $orderProblems = $this->orderProblems($item, $following);

            if ($orderProblems === []) {
                return $this->blankLineProblems($item, $following);
            }

            return $orderProblems;
        }

        return [];
    }

    /**
     * A LOCAL SCOPE that does not stand directly above an ON.
     *
     * @param  LocalScopeNode  $scope
     * @param  Option<ScriptNode>  $next
     * @return list<ScriptSyntaxError>
     */
    private function localScopeProblems(LocalScopeNode $scope, Option $next = new None()): array
    {
        $isAboveBlock = $next->filter(fn (ScriptNode $following): bool => $this->isBlockDirectlyUnder($scope, $following))->isDefined();

        if ($isAboveBlock) {
            return [];
        }

        return [
            ScriptSyntaxError::at($scope->line, __('scripts.language.script_layout_validator.local_scope')),
        ];
    }

    /**
     * Whether the line is a block standing directly under the LOCAL SCOPE, without a blank line between them.
     */
    private function isBlockDirectlyUnder(LocalScopeNode $scope, ScriptNode $candidate): bool
    {
        return $candidate instanceof HandlerNode && $this->blankLinesBetween($scope, $candidate) === 0;
    }

    /**
     * A part that stands below a part that should come after it.
     *
     * @param  ScriptNode  $item
     * @param  ScriptNode  $next
     * @return list<ScriptSyntaxError>
     */
    private function orderProblems(ScriptNode $item, ScriptNode $next): array
    {
        $isUseTooLate = $next instanceof UseNode && ! $item instanceof UseNode;

        if ($isUseTooLate) {
            return [
                ScriptSyntaxError::at($next->line, __('scripts.language.script_layout_validator.uses_on_top')),
            ];
        }

        $isGlobalScopeTooLate = $next instanceof GlobalScopeNode && self::sectionOf($item) > self::GLOBAL_SCOPE;

        if ($isGlobalScopeTooLate) {
            return [
                ScriptSyntaxError::at($next->line, __('scripts.language.script_layout_validator.global_scope_place')),
            ];
        }

        return [];
    }

    /**
     * A blank line too many or too few between two parts: none among the USE lines, one between all else.
     *
     * @param  ScriptNode  $item
     * @param  ScriptNode  $next
     * @return list<ScriptSyntaxError>
     */
    private function blankLineProblems(ScriptNode $item, ScriptNode $next): array
    {
        $isAmongUses = $item instanceof UseNode && $next instanceof UseNode;
        $wanted = $isAmongUses ? 0 : 1;

        $hasWantedBlankLines = $this->blankLinesBetween($item, $next) === $wanted;

        if ($hasWantedBlankLines) {
            return [];
        }

        $reason = $isAmongUses
            ? __('scripts.language.script_layout_validator.no_blank_among_uses')
            : __('scripts.language.script_layout_validator.one_blank_between_parts');

        return [
            ScriptSyntaxError::at($next->line, $reason),
        ];
    }

    /**
     * The blank lines between the end of one part and the start of the next; a comment belongs to the line under it.
     */
    private function blankLinesBetween(ScriptNode $item, ScriptNode $next): int
    {
        $blanks = 0;
        $start = $this->startLineOf($next);

        for ($line = self::endLineOf($item) + 1; $line < $start; $line++) {
            $isBlank = trim($this->textLines[$line - 1]) === '';
            $blanks += $isBlank ? 1 : 0;
        }

        return $blanks;
    }

    /**
     * The first line of a part: its own line, or the first of the comments directly above it.
     */
    private function startLineOf(ScriptNode $item): int
    {
        $start = $item->line;

        while ($start > 1 && str_starts_with(trim($this->textLines[$start - 2]), '#')) {
            $start--;
        }

        return $start;
    }

    /**
     * The last line of a part: the END of a block, else its own line.
     */
    private static function endLineOf(ScriptNode $item): int
    {
        if ($item instanceof HandlerNode) {
            return $item->endLine;
        }

        return $item->line;
    }

    /**
     * Which part of a script a line belongs to, in the order the parts stand.
     */
    private static function sectionOf(ScriptNode $item): int
    {
        return match (true) {
            $item instanceof UseNode => self::USES,
            $item instanceof GlobalScopeNode => self::GLOBAL_SCOPE,
            $item instanceof HandlerNode, $item instanceof LocalScopeNode => self::BLOCKS,
            default => self::STORE_LINES,
        };
    }
}
