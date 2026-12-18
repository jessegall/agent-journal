<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Support\CallTargetReader;

/**
 * Every call of some methods that the tool ties to them, read once from the whole tree: a new, a static call on a named
 * class and a call on $this in a class. For each method it also keeps why it has a call or a callable the tool cannot
 * follow, read from the files that write its word.
 */
final class MethodCallIndex
{
    /**
     * The words that name a constructor, a parent and the class itself in a static call.
     */
    private const array SPECIAL_CLASSES = [
        'self',
        'static',
        'parent',
    ];

    /**
     * Every tied call of each method, with the file it is in, by the method.
     *
     * @var array<string, list<array{TreeFile, New_|StaticCall|MethodCall}>>
     */
    private array $calls = [];

    /**
     * Why a method has calls the tool cannot follow, by the method.
     *
     * @var array<string, string>
     */
    private array $untiedCalls = [];

    /**
     * The method each tied call of the methods reaches, by the object id of the call.
     *
     * @var array<int, string>
     */
    private array $targets = [];

    /**
     * The calls of the methods, read from the files that write their words.
     *
     * @param  CodebaseTree  $tree
     * @param  list<TreeMethod>  $methods
     * @return self
     */
    public static function of(CodebaseTree $tree, array $methods): self
    {
        $index = new self();

        $index->read($tree, $methods);

        return $index;
    }

    /**
     * Every tied call of the method, with the file it is in.
     *
     * @param  string  $target  the method as a call names it, Class::method
     * @return list<array{TreeFile, New_|StaticCall|MethodCall}>
     */
    public function callsOf(string $target): array
    {
        return $this->calls[$target] ?? [];
    }

    /**
     * Why the method has a call the tool cannot follow, none when it follows every one.
     */
    public function untiedReasonOf(string $target): string|null
    {
        return $this->untiedCalls[$target] ?? null;
    }

    /**
     * The method of the index the call reaches, none for a call the index did not tie to one.
     */
    public function targetOf(Node $call): string|null
    {
        return $this->targets[spl_object_id($call)] ?? null;
    }

    /**
     * Reads every call of the methods: those the tool follows, and the reason a method has calls it cannot follow.
     *
     * @param  CodebaseTree  $tree
     * @param  list<TreeMethod>  $methods
     */
    private function read(CodebaseTree $tree, array $methods): void
    {
        $targets = [];
        $byWord = [];

        foreach ($methods as $method) {
            $targets[$method->target()] = true;

            $byWord[strtolower($method->word())][$method->target()] = $method;
        }

        $wordList = array_map(static fn (TreeMethod $method): string => $method->word(), $methods);
        $words = array_values(array_unique($wordList));

        foreach ($words === [] ? [] : $tree->files($words) as $file) {
            $tied = $this->readTiedCalls($file, $targets);

            foreach ($file->find(self::isCallSite(...)) as $site) {
                if (! isset($tied[spl_object_id($site)])) {
                    $this->noteUntiedCall($file, $site, $targets, $byWord);
                }
            }
        }
    }

    /**
     * Keeps the calls of the file that name one of the methods, and gives back every call the file's classes tie to a
     * method, by object id. A call in a trait is tied to no method, as $this there is the class that uses it.
     *
     * @param  TreeFile  $file
     * @param  array<string, true>  $targets
     * @return array<int, true>
     */
    private function readTiedCalls(TreeFile $file, array $targets): array
    {
        $tied = [];

        foreach ($file->nodesOf(ClassLike::class) as $class) {
            if ($class instanceof Trait_) {
                continue;
            }

            foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                if (TreeMethod::classOf($call) !== $class) {
                    continue;
                }

                $tied[spl_object_id($call)] = true;

                if (isset($targets[$target])) {
                    $this->targets[spl_object_id($call)] = $target;

                    $this->calls[$target][] = [
                        $file,
                        $call,
                    ];
                }
            }
        }

        return $tied;
    }

    /**
     * Whether the node may call a method, or name one as a callable.
     */
    private static function isCallSite(Node $node): bool
    {
        $isCall = $node instanceof New_ || $node instanceof StaticCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall;
        $isCallablePair = $node instanceof Array_ && self::isPair($node);

        return $isCall || $isCallablePair || ($node instanceof String_ && str_contains($node->value, '::'));
    }

    /**
     * Whether the array holds two items without keys, as a callable of an object or class and a method name does.
     */
    private static function isPair(Array_ $array): bool
    {
        $items = $array->items;

        return count($items) === 2 && $items[0]?->key === null && $items[1]?->key === null;
    }

    /**
     * Notes a call the classes did not tie to a method against each method of the index it may reach.
     *
     * @param  TreeFile  $file
     * @param  Node  $site
     * @param  array<string, true>  $targets
     * @param  array<string, array<string, TreeMethod>>  $byWord
     */
    private function noteUntiedCall(TreeFile $file, Node $site, array $targets, array $byWord): void
    {
        $line = $site->getStartLine();
        $place = "{$file->path}:{$line}";
        $namedTarget = self::namedTargetOf($site);

        if ($namedTarget !== null && isset($targets[$namedTarget])) {
            $this->untiedCalls[$namedTarget] ??= "called outside a class it can follow at {$place}";

            return;
        }

        $word = self::wordOf($site);
        $candidates = $word === null ? [] : $byWord[$word] ?? [];

        foreach ($candidates as $method) {
            if (self::mayReach($site, $method)) {
                $this->untiedCalls[$method->target()] ??= "called or named where the tool cannot follow it at {$place}";
            }
        }
    }

    /**
     * The method a new or a static call on a named class reaches, none for any other node or a class named by self,
     * static or parent outside a class.
     */
    private static function namedTargetOf(Node $site): string|null
    {
        $isNamedCall = ($site instanceof New_ || $site instanceof StaticCall) && $site->class instanceof Name;

        if (! $isNamedCall || in_array($site->class->toLowerString(), self::SPECIAL_CLASSES, true)) {
            return null;
        }

        $className = $site->class->getAttribute('resolvedName', $site->class)->toString();

        if ($site instanceof New_) {
            return CallTargetReader::targetOf($className, CallTargetReader::CONSTRUCTOR);
        }

        return $site->name instanceof Identifier ? CallTargetReader::targetOf($className, $site->name->toString()) : null;
    }

    /**
     * The word in small letters of the method the node calls or names, none when it names none.
     */
    private static function wordOf(Node $site): string|null
    {
        $isMethodCall = $site instanceof MethodCall || $site instanceof NullsafeMethodCall || $site instanceof StaticCall;

        return match (true) {
            $isMethodCall && $site->name instanceof Identifier => $site->name->toLowerString(),
            $site instanceof Array_ && $site->items[1]?->value instanceof String_ => strtolower($site->items[1]->value->value),
            $site instanceof String_ => strtolower(Str::afterLast($site->value, '::')),
            default => null,
        };
    }

    /**
     * Whether a call or name the classes did not tie may reach the method: a callable naming it, a static call on a
     * class named by a value or written in a trait, or a call on an object written in the method's class or in a trait.
     */
    private static function mayReach(Node $site, TreeMethod $method): bool
    {
        $class = TreeMethod::classOf($site);
        $isInTrait = $class instanceof Trait_;

        return match (true) {
            $site instanceof Array_, $site instanceof String_ => true,
            $site instanceof StaticCall => $isInTrait || ! $site->class instanceof Name,
            default => $isInTrait || $class === $method->class,
        };
    }
}
