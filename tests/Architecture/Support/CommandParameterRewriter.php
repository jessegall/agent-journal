<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Orders constructor parameters and names positional arguments that would otherwise change their bindings.
 */
final readonly class CommandParameterRewriter
{
    /**
     * @var array<string, list<Param>>
     */
    private array $orders;

    /**
     * @param  array<string, list<Param>>  $constructors
     */
    public function __construct(array $constructors)
    {
        $this->orders = array_change_key_case($constructors, CASE_LOWER);
    }

    /**
     * @param  array<string, list<Param>>  $constructors  the constructors in this file that need a new order
     */
    public function rewrite(ParsedFile $file, array $constructors): string
    {
        $names = $this->argumentNames($file);
        $edits = [];

        foreach ($constructors as $parameters) {
            array_push($edits, ...self::parameterEdits($file->code, $parameters, $names));
        }

        foreach ($names as $offset => $name) {
            $edits[] = [$offset, 0, $name];
        }

        return self::apply($file->code, $edits);
    }

    /**
     * @return array<int, string>
     */
    private function argumentNames(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $call) {
            $target = self::targetOf($call);

            if ($target === null || ! isset($this->orders[$target])) {
                continue;
            }

            $parameters = $this->orders[$target];
            $ordered = CommandParameterOrder::ordered($parameters);
            $needsNames = false;

            foreach ($call->getArgs() as $index => $argument) {
                if ($argument->unpack) {
                    throw new LogicException("{$file->path}:{$call->getStartLine()} unpacks arguments for {$target}.");
                }

                if ($argument->name !== null) {
                    continue;
                }

                $parameter = $parameters[$index] ?? throw new LogicException("Too many arguments for {$target}.");
                $needsNames = $needsNames || $ordered[$index] !== $parameter;

                if ($needsNames) {
                    $names[$argument->getStartFilePos()] = self::parameterName($parameter).': ';
                }
            }
        }

        return $names;
    }

    private static function parameterName(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name) && ! $parameter->variadic) {
            return $parameter->var->name;
        }

        throw new LogicException('A positional argument must name one declared parameter.');
    }

    private static function targetOf(New_ $call): string|null
    {
        if (! $call->class instanceof Name) {
            return null;
        }

        if (! $call->class->isSpecialClassName()) {
            return $call->class->toLowerString();
        }

        $class = self::enclosingClass($call);
        $name = $call->class->toLowerString() === 'parent' ? $class?->extends : $class?->namespacedName;

        return $name?->toLowerString();
    }

    private static function enclosingClass(Node $node): Class_|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node) {
            if ($parent instanceof Class_) {
                return $parent;
            }

            $parent = $parent->getAttribute('parent');
        }

        return null;
    }

    /**
     * @param  list<Param>  $parameters
     * @param  array<int, string>  $names
     * @return list<array{int, int, string}>
     */
    private static function parameterEdits(string $code, array $parameters, array &$names): array
    {
        $sections = [];
        $fragments = [];

        foreach ($parameters as $parameter) {
            $comment = $parameter->getComments()[0] ?? null;
            $start = $comment?->getStartFilePos() ?? $parameter->getStartFilePos();
            $length = $parameter->getEndFilePos() - $start + 1;
            $calls = self::namesWithin($names, $start, $length);
            $sections[] = [$start, $length];
            $fragments[spl_object_id($parameter)] = self::apply(substr($code, $start, $length), $calls);
        }

        $edits = [];

        foreach (CommandParameterOrder::ordered($parameters) as $index => $parameter) {
            [$start, $length] = $sections[$index];
            $edits[] = [$start, $length, $fragments[spl_object_id($parameter)]];
        }

        return $edits;
    }

    /**
     * @param  array<int, string>  $names
     * @return list<array{int, int, string}>
     */
    private static function namesWithin(array &$names, int $start, int $length): array
    {
        $edits = [];

        foreach ($names as $offset => $name) {
            if ($offset >= $start && $offset < $start + $length) {
                $edits[] = [$offset - $start, 0, $name];
                unset($names[$offset]);
            }
        }

        return $edits;
    }

    /**
     * @param  list<array{int, int, string}>  $edits
     */
    private static function apply(string $code, array $edits): string
    {
        usort($edits, static fn (array $left, array $right) => $right[0] <=> $left[0]);

        foreach ($edits as [$offset, $length, $text]) {
            $code = substr_replace($code, $text, $offset, $length);
        }

        return $code;
    }
}
