<?php

declare(strict_types=1);

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Support\NamedIfScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\IfQuestionName;
use Tools\Refactoring\IfQuestionScope;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/method-extraction.php';

/**
 * Plans named questions for if conditions and applies the names accepted in the plan.
 *
 * @phpstan-type Question array{file: string, line: int, start: int, condition: string, name: string, negated: bool, review: string}
 */
final class IfQuestionFixer extends RefactoringTool
{
    /** @var list<Question> */
    private array $plan = [];

    /** @param array<string, array<int, Question>> $accepted */
    public function __construct(private readonly array $accepted = [], private readonly bool $isApplyingPlan = false) {}

    /** @return list<Question> */
    public function plan(): array
    {
        return $this->plan;
    }

    protected function editsOf(ParsedFile $file): array
    {
        $edits = [];
        $methods = [];
        $names = [];
        $entries = $this->accepted[$file->path] ?? [];

        foreach (NamedIfScan::conditionsIn($file) as $condition) {
            $start = $condition->getStartFilePos();
            $text = textOf($file->code, $condition);
            $scope = IfQuestionScope::for($condition);

            if (! $this->isApplyingPlan) {
                $this->suggest($file, $condition, $text, $scope);

                continue;
            }

            $entry = $entries[$start] ?? null;

            if ($entry === null) {
                continue;
            }

            unset($entries[$start]);

            if ($entry['condition'] !== $text || $scope === null) {
                $this->leaveForHand($file, "line {$entry['line']}: the condition changed or needs its local scope");

                continue;
            }

            if ($entry['name'] === '') {
                $this->leaveForHand($file, "line {$entry['line']}: choose a question name in the plan");

                continue;
            }

            $classEnd = $scope->class->getEndFilePos();
            $name = $entry['name'];

            if (! self::isAvailableName($name, $scope->class) || isset($names[$classEnd][strtolower($name)])) {
                $this->leaveForHand($file, "line {$entry['line']}: choose an unused valid method name instead of {$name}");

                continue;
            }

            $names[$classEnd][strtolower($name)] = true;
            $call = $this->call($name, $scope);
            $edits[] = SourceEdit::replacing($condition, $entry['negated'] ? '! '.$call : $call);
            $methods[$classEnd][] = $this->method($file, $condition, $scope, $entry);
        }

        foreach ($entries as $entry) {
            $this->leaveForHand($file, "line {$entry['line']}: the planned condition moved");
        }

        foreach ($methods as $end => $additions) {
            $edits[] = SourceEdit::inserting($end, implode('', $additions));
        }

        return $edits;
    }

    private function suggest(ParsedFile $file, Expr $condition, string $text, IfQuestionScope|null $scope): void
    {
        $suggestion = IfQuestionName::for($condition);
        $name = $suggestion['name'];
        $review = match (true) {
            $scope === null => 'Extract by hand. This condition depends on its local scope or has an unknown parameter type.',
            $name === '' => 'Choose a name for the question.',
            ! self::isAvailableName($name, $scope->class) => 'Choose a name absent from this class and its parents.',
            default => '',
        };

        $this->plan[] = [
            'file' => $file->path,
            'line' => $condition->getStartLine(),
            'start' => $condition->getStartFilePos(),
            'condition' => $text,
            'name' => $name,
            'negated' => $suggestion['negated'],
            'review' => $review,
        ];
    }

    private static function isAvailableName(string $name, ClassLike $class): bool
    {
        if (preg_match('/^[a-z][A-Za-z0-9]*$/D', $name) !== 1 || $class->getMethod($name) !== null) {
            return false;
        }

        $className = $class->namespacedName?->toString();

        return $className === null || ! Reflector::exists($className) || ! Reflector::of($className)->hasMethod($name);
    }

    private function call(string $name, IfQuestionScope $scope): string
    {
        $receiver = $scope->isStatic ? 'self::' : '$this->';
        $arguments = implode(', ', array_map(static fn (string $variable) => '$'.$variable, array_keys($scope->parameters)));

        return "{$receiver}{$name}({$arguments})";
    }

    /** @param Question $entry */
    private function method(ParsedFile $file, Expr $condition, IfQuestionScope $scope, array $entry): string
    {
        $modifier = $scope->isStatic ? 'static ' : '';
        $parameters = [];

        foreach ($scope->parameters as $variable => $type) {
            $parameters[] = $type.' $'.$variable;
        }

        $signature = "    private {$modifier}function {$entry['name']}(".implode(', ', $parameters).'): bool';

        if (strlen($signature) > 120) {
            $signature = "    private {$modifier}function {$entry['name']}(\n        ".implode(",\n        ", $parameters).",\n    ): bool";
        }

        $question = $entry['negated'] && $condition instanceof BooleanNot ? $condition->expr : $condition;
        $expression = oneLevel(textOf($file->code, $question));
        $inverse = $entry['negated'] && ! $condition instanceof BooleanNot;
        $answer = match (true) {
            $inverse => "! ({$expression})",
            self::returnsBoolean($question) => $expression,
            default => "(bool) ({$expression})",
        };

        return "\n{$signature}\n    {\n        return {$answer};\n    }\n";
    }

    private static function returnsBoolean(Expr $expression): bool
    {
        if ($expression instanceof Expr\BinaryOp) {
            return in_array($expression->getOperatorSigil(), ['===', '!==', '==', '!=', '<', '>', '<=', '>=',
                '&&', '||', 'and', 'or', 'xor'], true);
        }

        if ($expression instanceof Expr\FuncCall && $expression->name instanceof Name) {
            $name = $expression->name->getLast();

            return str_starts_with($name, 'is_') || str_starts_with($name, 'ctype_')
                || in_array($name, ['str_starts_with', 'str_ends_with', 'str_contains', 'in_array', 'array_key_exists',
                    'file_exists', 'method_exists', 'class_exists', 'interface_exists', 'trait_exists'], true);
        }

        return $expression instanceof Expr\Instanceof_ || $expression instanceof Expr\Isset_
            || $expression instanceof Expr\Empty_ || $expression instanceof BooleanNot;
    }
}

/** @param list<string> $arguments */
function nameIfConditions(array $arguments): int
{
    $mode = $arguments[1] ?? '';
    $plan = $arguments[2] ?? '';

    if ($plan === '' || ! in_array($mode, ['--plan', '--apply'], true)) {
        fwrite(STDERR, "Usage: php tools/refactoring/name-if-conditions.php --plan <file> [paths...] | --apply <file>\n");

        return 2;
    }

    if ($mode === '--plan') {
        $paths = array_slice($arguments, 3);

        if ($paths === []) {
            $paths = ['app', ...glob('domain/*/src', GLOB_ONLYDIR) ?: []];
        }

        $fixer = new IfQuestionFixer();
        $fixer->run([$arguments[0], ...$paths]);
        $text = json_encode($fixer->plan(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        file_put_contents($plan, $text."\n");
        echo count($fixer->plan())." if conditions listed in {$plan}\n";

        return 0;
    }

    $text = file_get_contents($plan);

    if ($text === false) {
        return 2;
    }

    $entries = [];

    foreach (json_decode($text, true, flags: JSON_THROW_ON_ERROR) as $entry) {
        $entries[$entry['file']][$entry['start']] = $entry;
    }

    return new IfQuestionFixer($entries, isApplyingPlan: true)->run([$arguments[0], '--apply', ...array_keys($entries)]);
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(nameIfConditions($argv));
}
