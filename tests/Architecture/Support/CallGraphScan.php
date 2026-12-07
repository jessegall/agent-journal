<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\CommandHandler;
use App\Models\Support\Concerns\IsReadOnly;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use ReflectionClass;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What one file adds to the call graph: an edge for each call a method makes, to the method whose code runs, or to
 * "?::name" when the receiver's class cannot be told; a change for each public model method that writes its own rows;
 * and an entry for each command handler's handle().
 *
 * @phpstan-type GraphFact array{kind: 'edge'|'change'|'entry', from: string, to: string, line: int}
 *
 * @implements FileScan<GraphFact>
 */
final readonly class CallGraphScan implements FileScan
{
    /**
     * A model method's body that writes its own rows: it saves, deletes, inserts or makes a new one of itself.
     */
    private const string WRITES = '/\$this->(save|saveAndAssert|assertSaved|delete|forceDelete|update|'
        .'increment|decrement|touch)\(|new (self|static)\b|(self|static)::query\(\)->(insert|update|delete|upsert)/';

    /**
     * The types a file's calls are read with come from the models, so the key holds a digest of every model file.
     */
    public function key(): string
    {
        return 'call-graph-5-'.ModelFileList::digest();
    }

    /**
     * @return list<GraphFact>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            $class = $type->namespacedName?->toString();

            if ($class === null || (! class_exists($class) && ! trait_exists($class))) {
                continue;
            }

            foreach ($type->getMethods() as $method) {
                array_push($facts, ...self::factsOf($class, $method, $file));
            }
        }

        return $facts;
    }

    /**
     * @return list<GraphFact>
     */
    private static function factsOf(string $class, Stmt\ClassMethod $method, ParsedFile $file): array
    {
        $from = "{$class}::{$method->name->toString()}";
        $types = new MethodTypeReader($class, $method);
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Expr\CallLike::class) as $call) {
            $to = self::targetOf($call, $types);

            if ($to !== null) {
                $facts[] = ['kind' => 'edge', 'from' => $from, 'to' => $to, 'line' => $call->getStartLine()];
            }
        }

        if (self::isChange($class, $method, $file)) {
            $facts[] = ['kind' => 'change', 'from' => $from, 'to' => $from, 'line' => $method->getStartLine()];
        }

        if ($method->name->toString() === 'handle' && is_a($class, CommandHandler::class, true)) {
            $facts[] = ['kind' => 'entry', 'from' => $from, 'to' => $from, 'line' => $method->getStartLine()];
        }

        return $facts;
    }

    /**
     * The method a call runs, as the class whose code holds it and the method's name; "?::name" for a receiver
     * whose class cannot be told, and none for a call on a list or an option, or a call with no name.
     */
    private static function targetOf(Expr\CallLike $call, MethodTypeReader $types): string|null
    {
        $isNamed = ($call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall
            || $call instanceof Expr\StaticCall) && $call->name instanceof Node\Identifier;

        if (! $isNamed) {
            return null;
        }

        $name = $call->name->toString();
        $receiver = $types->receiverOf($call);

        return match (true) {
            $receiver === null => "?::{$name}",
            MethodTypeReader::isList($receiver) => null,
            default => self::codeOwnerOf($receiver, $name)."::{$name}",
        };
    }

    /**
     * The class or trait whose code holds the method, so a call reaches the same node the trait's own file adds.
     */
    private static function codeOwnerOf(string $receiver, string $name): string
    {
        static $owners = [];

        return $owners["{$receiver}::{$name}"] ??= self::readCodeOwnerOf($receiver, $name);
    }

    private static function readCodeOwnerOf(string $receiver, string $name): string
    {
        // parent and self name no class to reflect, and a closure has no reflected __invoke.
        if (! Reflector::exists($receiver) || ! method_exists($receiver, $name)) {
            return $receiver;
        }

        $class = new ReflectionClass($receiver);

        if (! $class->hasMethod($name)) {
            return $receiver;
        }

        $method = $class->getMethod($name);
        $declaring = $method->getDeclaringClass();

        if ($method->getFileName() === $declaring->getFileName()) {
            return $declaring->getName();
        }

        return self::traitHolding($declaring, (string) $method->getFileName()) ?? $declaring->getName();
    }

    /**
     * @param  ReflectionClass<object>  $class
     */
    private static function traitHolding(ReflectionClass $class, string $file): string|null
    {
        foreach ($class->getTraits() as $trait) {
            if ($trait->getFileName() === $file) {
                return $trait->getName();
            }

            $nested = self::traitHolding($trait, $file);

            if ($nested !== null) {
                return $nested;
            }
        }

        return null;
    }

    /**
     * Whether a public method of a model writes its own rows, itself or through a private method of its class; a
     * read-only model, a view over another model's table, writes none.
     */
    private static function isChange(string $class, Stmt\ClassMethod $method, ParsedFile $file): bool
    {
        $isModel = class_exists($class) && is_subclass_of($class, Model::class)
            && ! in_array(IsReadOnly::class, class_uses_recursive($class), true);

        if (! $isModel || ! $method->isPublic()) {
            return false;
        }

        return self::writes($method, $file) || array_any(
            self::privateMethodsCalled($method),
            static fn (Stmt\ClassMethod $private) => self::writes($private, $file),
        );
    }

    private static function writes(Stmt\ClassMethod $method, ParsedFile $file): bool
    {
        $start = $method->getStartFilePos();
        $body = substr($file->code, $start, $method->getEndFilePos() - $start + 1);

        return preg_match(self::WRITES, $body) === 1;
    }

    /**
     * @return list<Stmt\ClassMethod>
     */
    private static function privateMethodsCalled(Stmt\ClassMethod $method): array
    {
        $type = $method->getAttribute('parent');
        $called = [];

        if (! $type instanceof Stmt\ClassLike) {
            return [];
        }

        foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Expr\MethodCall::class) as $call) {
            $isCallOnThis = $call->var instanceof Expr\Variable && $call->var->name === 'this'
                && $call->name instanceof Node\Identifier;
            $private = $isCallOnThis ? $type->getMethod($call->name->toString()) : null;

            if ($private !== null && ! $private->isPublic()) {
                $called[] = $private;
            }
        }

        return $called;
    }
}
