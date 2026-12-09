<?php

declare(strict_types=1);

use App\Support\Reflection\Reflector;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\NamedIfScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\IfQuestionAssertion;
use Tools\Refactoring\IfQuestionName;
use Tools\Refactoring\IfQuestionScope;
use Tools\Refactoring\IfQuestionTypePlan;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/method-extraction.php';

/**
 * Fixes what NamedIfTest finds.
 *
 * Plans named questions for if conditions and applies the names accepted in the plan.
 *
 * @phpstan-type Question array{file: string, line: int, start: int, condition: string, name: string, negated: bool, review: string, argumentTypes?: array<string, string>}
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
            $entry = $entries[$start] ?? null;
            $scope = IfQuestionScope::for($condition, $entry['argumentTypes'] ?? []);

            if (! $this->isApplyingPlan) {
                $this->suggest($file, $condition, $text, $scope);

                continue;
            }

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

            $key = strtolower($name);
            $definition = [
                $entry['condition'],
                $entry['negated'],
                $scope->isStatic,
                $scope->parameters,
            ];
            $previous = $names[$classEnd][$key] ?? null;

            if (! self::isAvailableName($name, $scope->class) || ($previous !== null && $previous !== $definition)) {
                $this->leaveForHand($file, "line {$entry['line']}: choose an unused valid method name instead of {$name}");

                continue;
            }

            $call = $this->call($name, $scope);
            $edits[] = SourceEdit::replacing($condition, $entry['negated'] ? '! '.$call : $call);

            if ($previous === null) {
                $names[$classEnd][$key] = $definition;
                $methods[$classEnd][] = $this->method($file, $condition, $scope, $entry);
            }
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
        $parameterTags = [];
        $defaults = self::nullableDefaults($scope->parameters);

        foreach ($scope->parameters as $variable => $type) {
            $native = self::nativeParameterType($type);
            $parameter = $native.' $'.$variable.($defaults[$variable] ?? '');
            $parameters[] = $parameter;
            $documented = IfQuestionAssertion::documentedType($type);

            if ($documented !== $native) {
                $parameterTags[] = '@param  '.$documented.'  $'.$variable;
            }
        }

        $signature = "    private {$modifier}function {$entry['name']}(".implode(', ', $parameters).'): bool';

        if (strlen($signature) > 120) {
            $signature = "    private {$modifier}function {$entry['name']}(\n        ".implode(",\n        ", $parameters).",\n    ): bool";
        }

        $question = $entry['negated'] && $condition instanceof BooleanNot ? $condition->expr : $condition;
        $expression = oneLevel(textOf($file->code, $question));
        $inverse = $entry['negated'] && ! $condition instanceof BooleanNot;
        $resultCode = match (true) {
            $inverse => oneLevel(new Standard()->prettyPrintExpr(self::oppositeOf($question))),
            self::returnsBoolean($question) => $expression,
            default => "(bool) ({$expression})",
        };

        $tags = [
            ...$parameterTags,
            ...IfQuestionAssertion::for($question, $inverse),
        ];
        $declaration = match (count($tags)) {
            0 => '',
            1 => '    /** '.$tags[0]." */\n",
            default => "    /**\n     * ".implode("\n     * ", $tags)."\n     */\n",
        };

        return "\n{$declaration}{$signature}\n    {\n        return {$resultCode};\n    }\n";
    }

    private static function nativeParameterType(string $type): string
    {
        if (in_array('resource', explode('|', ltrim($type, '?')), true)) {
            return 'mixed';
        }

        return $type;
    }

    public static function oppositeOf(Expr $expression): Expr
    {
        return match (true) {
            $expression instanceof BooleanNot => $expression->expr,
            $expression instanceof BinaryOp\Identical => new BinaryOp\NotIdentical($expression->left, $expression->right),
            $expression instanceof BinaryOp\NotIdentical => new BinaryOp\Identical($expression->left, $expression->right),
            $expression instanceof BinaryOp\Equal => new BinaryOp\NotEqual($expression->left, $expression->right),
            $expression instanceof BinaryOp\NotEqual => new BinaryOp\Equal($expression->left, $expression->right),
            $expression instanceof BinaryOp\Smaller, $expression instanceof BinaryOp\SmallerOrEqual,
            $expression instanceof BinaryOp\Greater, $expression instanceof BinaryOp\GreaterOrEqual => new BinaryOp\Identical($expression, new Expr\ConstFetch(new Name('false'))),
            $expression instanceof BinaryOp\BooleanAnd => new BinaryOp\BooleanOr(
                self::oppositeOf($expression->left),
                self::oppositeOf($expression->right),
            ),
            $expression instanceof BinaryOp\BooleanOr => new BinaryOp\BooleanAnd(
                self::oppositeOf($expression->left),
                self::oppositeOf($expression->right),
            ),
            default => new BooleanNot($expression),
        };
    }

    /**
     * @param  array<string, string>  $parameters
     * @return array<string, string>
     */
    private static function nullableDefaults(array $parameters): array
    {
        $defaults = [];

        foreach (array_reverse($parameters, true) as $name => $type) {
            if (! str_starts_with($type, '?') && ! in_array('null', explode('|', $type), true)) {
                break;
            }

            $defaults[$name] = ' = null';
        }

        return $defaults;
    }

    private static function returnsBoolean(Expr $expression): bool
    {
        if ($expression instanceof BinaryOp) {
            return in_array($expression->getOperatorSigil(), [
                '===',
                '!==',
                '==',
                '!=',
                '<',
                '>',
                '<=',
                '>=',
                '&&',
                '||',
                'and',
                'or',
                'xor',
            ], true);
        }

        if ($expression instanceof Expr\FuncCall && $expression->name instanceof Name) {
            $name = $expression->name->getLast();

            return str_starts_with($name, 'is_') || str_starts_with($name, 'ctype_')
                || in_array($name, [
                    'str_starts_with',
                    'str_ends_with',
                    'str_contains',
                    'in_array',
                    'array_key_exists',
                    'file_exists',
                    'method_exists',
                    'class_exists',
                    'interface_exists',
                    'trait_exists',
                ], true);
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
        $paths = array_values(array_filter(
            array_slice($arguments, 3),
            static fn (string $argument) => ! str_starts_with($argument, '--'),
        ));

        if ($paths === []) {
            $paths = [
                'app',
                ...DomainFileReader::foldersMatching('domain/*/src'),
            ];
        }

        $fixer = new IfQuestionFixer();
        $fixer->run([$arguments[0], ...$paths]);
        $entries = $fixer->plan();
        $previous = questionPlanOption($arguments, '--previous-plan=');
        $observations = questionPlanOption($arguments, '--type-observations=');

        if ($previous !== null && $observations !== null) {
            $entries = IfQuestionTypePlan::read($previous, $observations)->attach($entries);
        }

        $names = selectedNamesIn($arguments);
        $reviewedOnly = in_array('--reviewed-only', $arguments, true);
        $reviewed = [];

        foreach ($entries as $entry) {
            $name = $names[$entry['file'].':'.$entry['line']] ?? null;

            if ($reviewedOnly && $name === null) {
                continue;
            }

            $entry['name'] = $name ?? $entry['name'];
            $reviewed[] = $entry;
        }

        $text = json_encode($reviewed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        file_put_contents($plan, $text."\n");
        echo count($reviewed)." if conditions listed in {$plan}\n";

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

    return new IfQuestionFixer($entries, isApplyingPlan: true)->run([
        $arguments[0],
        '--apply',
        ...array_keys($entries),
    ]);
}

/** @param list<string> $arguments */
function questionPlanOption(array $arguments, string $prefix): string|null
{
    $argument = array_find($arguments, static fn (string $value) => str_starts_with($value, $prefix));

    if ($argument === null) {
        return null;
    }

    return substr($argument, strlen($prefix));
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(nameIfConditions($argv));
}
