<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Resolver\Attributes\Load;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;

final class ResolverRelationshipLayout
{
    /** @var array<int, array{length: int, code: string}> */
    private array $edits = [];

    private function __construct(private readonly string $code) {}

    public static function loaded(ParsedFile $file): string
    {
        $written = self::rewriteOnce($file);

        if ($written === $file->code) {
            return $written;
        }

        return self::loaded(ParsedFile::fromCode($file->path, $written));
    }

    private static function rewriteOnce(ParsedFile $file): string
    {
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $constructor = $class->getMethod('__construct');

            if ($constructor === null) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                $statements = array_values($method->stmts ?? []);

                for ($index = 1; $index < count($statements); $index++) {
                    $read = ResolverRelationshipRead::after(
                        $statements[$index - 1],
                        $statements[$index],
                        ...$constructor->params,
                    );

                    if ($read === null) {
                        continue;
                    }

                    $layout = new self($file->code);

                    if ($layout->rewrite($class, $method, $read)) {
                        return $layout->written();
                    }
                }
            }
        }

        return $file->code;
    }

    private function rewrite(Class_ $class, ClassMethod $method, ResolverRelationshipRead $read): bool
    {
        $uses = self::laterUses($method, $read);

        if ($uses === [] || ! $this->loadRelationship($read)) {
            return false;
        }

        foreach ($uses as $use) {
            if (! $this->removePassedParameter($class, $read, $use)) {
                $this->replace($use, '$'.$read->record.'->'.$read->relationship);
            }
        }

        $start = $read->statement->getStartFilePos();
        $end = $read->statement->getEndFilePos() + 1;
        $before = substr($this->code, 0, $start);
        $lineStart = (int) strrpos($before, "\n") + 1;

        if (trim(substr($before, $lineStart)) === '' && substr($this->code, $end, 1) === "\n") {
            $this->edit($lineStart, $end + 1, '');
        } else {
            $this->edit($start, $end, '');
        }

        return true;
    }

    /** @return list<Variable> */
    private static function laterUses(ClassMethod $method, ResolverRelationshipRead $read): array
    {
        $uses = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($method->stmts ?? [], Variable::class) as $variable) {
            if ($variable->getStartFilePos() <= $read->statement->getEndFilePos()) {
                continue;
            }

            if ($variable->name === $read->record && ! self::isReadIn($variable, $method)) {
                return [];
            }

            if ($variable->name !== $read->related) {
                continue;
            }

            if (! self::isReadIn($variable, $method)) {
                return [];
            }

            $uses[] = $variable;
        }

        return $uses;
    }

    private static function isReadIn(Variable $variable, ClassMethod $method): bool
    {
        $parent = $variable->getAttribute('parent');

        if (($parent instanceof Assign || $parent instanceof AssignRef || $parent instanceof AssignOp)
            && $parent->var === $variable) {
            return false;
        }

        while ($parent instanceof Node && ! $parent instanceof FunctionLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent === $method;
    }

    private function loadRelationship(ResolverRelationshipRead $read): bool
    {
        foreach ($read->resolver->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() !== Load::class) {
                    continue;
                }

                foreach ($attribute->args as $argument) {
                    if (! $argument->value instanceof String_ || $argument->unpack) {
                        return false;
                    }

                    if ($argument->value->value === $read->relationship) {
                        return true;
                    }
                }

                $end = $attribute->getEndFilePos();
                $argument = var_export($read->relationship, true);

                if ($attribute->args === []) {
                    $this->replace($attribute, "Load({$argument})");
                } else {
                    $last = $attribute->args[array_key_last($attribute->args)];
                    $offset = $last->getEndFilePos() + 1;
                    $this->edit($offset, $end, ", {$argument}");
                }

                return true;
            }
        }

        $start = $read->resolver->getStartFilePos();
        $argument = var_export($read->relationship, true);
        $this->edit($start, $start, "#[\\App\\Support\\Resolver\\Attributes\\Load({$argument})] ");

        return true;
    }

    private function removePassedParameter(Class_ $class, ResolverRelationshipRead $read, Variable $use): bool
    {
        $argument = $use->getAttribute('parent');
        $call = $argument instanceof Node ? $argument->getAttribute('parent') : null;

        if (! $call instanceof MethodCall || ! $call->name instanceof Identifier
            || ! ResolverRelationshipRead::isVariable($call->var, 'this') || $call->isFirstClassCallable()) {
            return false;
        }

        $method = $class->getMethod($call->name->toString());
        $calls = new NodeFinder()->findInstanceOf($class->stmts, MethodCall::class);
        $matching = array_filter($calls, static fn (MethodCall $called) => $called->name instanceof Identifier
            && $called->name->toLowerString() === $call->name->toLowerString());

        if ($method === null || ! $method->isPrivate() || $method->getDocComment() !== null || count($matching) !== 1) {
            return false;
        }

        $arguments = array_values($call->getArgs());
        $parameters = array_values($method->params);

        foreach ($arguments as $index => $arg) {
            if ($arg->name !== null || $arg->unpack || $arg->byRef) {
                return false;
            }

            if ($arg === $argument) {
                $relatedIndex = $index;
            }

            if (ResolverRelationshipRead::isVariable($arg->value, $read->record)) {
                $recordIndex = $index;
            }
        }

        if (! isset($relatedIndex, $recordIndex, $parameters[$relatedIndex], $parameters[$recordIndex])) {
            return false;
        }

        $related = $parameters[$relatedIndex];
        $record = $parameters[$recordIndex];

        if ($related->byRef || $related->variadic || ! $related->var instanceof Variable
            || ! $record->var instanceof Variable || ! is_string($record->var->name)) {
            return false;
        }

        $variables = new NodeFinder()->findInstanceOf($method->stmts ?? [], Variable::class);

        foreach ($variables as $variable) {
            if (in_array($variable->name, [$record->var->name, $related->var->name], true)
                && ! self::isReadIn($variable, $method)) {
                return false;
            }
        }

        foreach ($variables as $variable) {
            if ($variable->name === $related->var->name) {
                $this->replace($variable, '$'.$record->var->name.'->'.$read->relationship);
            }
        }

        $this->removeListItem($arguments, $relatedIndex);
        $this->removeListItem($parameters, $relatedIndex);

        return true;
    }

    /** @param list<Node> $nodes */
    private function removeListItem(array $nodes, int $index): void
    {
        if (isset($nodes[$index + 1])) {
            $this->edit($nodes[$index]->getStartFilePos(), $nodes[$index + 1]->getStartFilePos(), '');

            return;
        }

        $this->edit($nodes[$index - 1]->getEndFilePos() + 1, $nodes[$index]->getEndFilePos() + 1, '');
    }

    private function replace(Node $node, string $code): void
    {
        $this->edit($node->getStartFilePos(), $node->getEndFilePos() + 1, $code);
    }

    private function edit(int $start, int $end, string $code): void
    {
        $this->edits[$start] = ['length' => $end - $start, 'code' => $code];
    }

    private function written(): string
    {
        $code = $this->code;
        $edits = $this->edits;
        krsort($edits);

        foreach ($edits as $start => $edit) {
            $code = substr_replace($code, $edit['code'], $start, $edit['length']);
        }

        return $code;
    }
}
