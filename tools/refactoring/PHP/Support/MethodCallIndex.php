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
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Support\CallTargetReader;

/**
 * Every call of some methods that the tool ties to them: a new, a static call on a named class, a call on $this in a
 * class and a call on an object whose class the tree gives. For each method it also keeps why it has a call or a
 * callable the tool cannot follow. The calls of a word are read from the files that write it, once, when a method of
 * that word is first read.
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
     * The kinds of node that may call a method or name one as a callable, which the node index the calls are read
     * from holds.
     */
    public const array CALL_SITES = [
        New_::class,
        StaticCall::class,
        MethodCall::class,
        NullsafeMethodCall::class,
        Array_::class,
        String_::class,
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
     * The indexed methods by the word a call writes for them, in small letters.
     *
     * @var array<string, array<string, TreeMethod>>
     */
    private array $methodsByWord = [];

    /**
     * The indexed methods by the method as a call names it.
     *
     * @var array<string, TreeMethod>
     */
    private array $methods = [];

    /**
     * The spellings each word of the indexed methods is written in, by the word in small letters.
     *
     * @var array<string, list<string>>
     */
    private array $spellings = [];

    /**
     * The words whose calls are read, by the word in small letters.
     *
     * @var array<string, true>
     */
    private array $readWords = [];

    /**
     * Every call and callable that writes a word of the indexed methods, by the word in small letters, with its file;
     * none until a method is first asked about.
     *
     * @var array<string, list<array{TreeFile, Node}>>|null
     */
    private array|null $sites = null;

    /**
     * The types of the objects calls are made on.
     */
    private readonly TreeValueTypeReader $valueTypes;

    /**
     * The types above each class, which a call on an object of the class may reach.
     */
    private readonly TypeFamilyIndex $types;

    /**
     * @param  CodebaseTree  $tree  the tree the calls are read from
     * @param  TreeNodeIndex  $nodes  the calls and callables of the tree, from one walk of each file
     */
    private function __construct(
        private readonly CodebaseTree $tree,
        private readonly TreeNodeIndex $nodes,
    ) {
        $this->types = new TypeFamilyIndex($tree);
        $this->valueTypes = new TreeValueTypeReader($tree, $this->types);
    }

    /**
     * The index of the calls of the methods, read from the files that write their words as they are asked about.
     *
     * @param  CodebaseTree  $tree
     * @param  list<TreeMethod>  $methods
     * @param  TreeNodeIndex  $nodes  holds the kinds of CALL_SITES
     * @return self
     */
    public static function of(CodebaseTree $tree, array $methods, TreeNodeIndex $nodes): self
    {
        $index = new self($tree, $nodes);

        foreach ($methods as $method) {
            $word = $method->word();
            $lower = strtolower($word);

            $index->methods[$method->target()] = $method;

            $index->methodsByWord[$lower][$method->target()] = $method;

            $index->spellings[$lower][] = $word;
        }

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
        $this->readCallsOfMethod($target);

        return $this->calls[$target] ?? [];
    }

    /**
     * Why the method has a call the tool cannot follow, none when it follows every one.
     */
    public function untiedReasonOf(string $target): string|null
    {
        $this->readCallsOfMethod($target);

        return $this->untiedCalls[$target] ?? null;
    }

    /**
     * The method of the index the call reaches, none for a call the index did not tie to one.
     */
    public function targetOf(Node $call): string|null
    {
        $word = self::siteWordOf($call);

        if ($word !== null) {
            $this->readWord($word);
        }

        return $this->targets[spl_object_id($call)] ?? null;
    }

    /**
     * Reads the calls of the word of the indexed method, once.
     */
    private function readCallsOfMethod(string $target): void
    {
        $method = $this->methods[$target] ?? null;

        if ($method !== null) {
            $this->readWord(strtolower($method->word()));
        }
    }

    /**
     * Reads every call and callable that writes the word, from the files that write it: the ones it ties to an indexed
     * method, and the reason an indexed method of the word has one it cannot follow.
     */
    private function readWord(string $word): void
    {
        if (isset($this->readWords[$word]) || ! isset($this->spellings[$word])) {
            return;
        }

        $this->readWords[$word] = true;

        $this->sites ??= $this->sitesByWord();

        foreach ($this->sites[$word] ?? [] as [$file, $site]) {
            $this->readSite($file, $site);
        }
    }

    /**
     * Every call and callable in the files that write a word of the indexed methods, by the word it writes, from one
     * walk of each file.
     *
     * @return array<string, list<array{TreeFile, Node}>>
     */
    private function sitesByWord(): array
    {
        $sites = [];

        foreach (self::CALL_SITES as $type) {
            foreach ($this->nodes->nodesOf($type) as [$file, $site]) {
                $word = self::isCallSite($site) ? self::siteWordOf($site) : null;

                if ($word !== null && isset($this->spellings[$word])) {
                    $sites[$word][] = [
                        $file,
                        $site,
                    ];
                }
            }
        }

        return $sites;
    }

    /**
     * Ties the call to the method it reaches when that is an indexed one, or notes it as one the tool cannot follow.
     */
    private function readSite(TreeFile $file, Node $site): void
    {
        $target = $this->reachedTargetOf($site);

        if ($target === null) {
            $this->noteUntiedCall($file, $site);

            return;
        }

        if (isset($this->methods[$target]) && ($site instanceof New_ || $site instanceof StaticCall || $site instanceof MethodCall)) {
            $this->targets[spl_object_id($site)] = $target;

            $this->calls[$target][] = [
                $file,
                $site,
            ];
        }
    }

    /**
     * The method the call reaches, as a call names it, whether the index holds it or not; none for a call the tree
     * cannot tie: one outside a class, one on self, static or parent in a trait, one on an object it cannot type, a
     * callable.
     */
    private function reachedTargetOf(Node $site): string|null
    {
        $class = TreeMethod::classOf($site);
        $className = $class?->namespacedName?->toString();

        if ($className === null) {
            return null;
        }

        return match (true) {
            $site instanceof New_, $site instanceof StaticCall => $this->namedClassTargetOf($site, $class, $className),
            $site instanceof MethodCall && $site->name instanceof Identifier => $this->methodCallTargetOf($site, $class, $className),
            default => null,
        };
    }

    /**
     * The method a new or a static call on a named class reaches; self and static stand for the class it is written
     * in, which a trait does not know.
     */
    private function namedClassTargetOf(New_|StaticCall $site, ClassLike $class, string $className): string|null
    {
        $isSpecial = $site->class instanceof Name && in_array($site->class->toLowerString(), self::SPECIAL_CLASSES, true);

        if (! $site->class instanceof Name || ($isSpecial && $class instanceof Trait_)) {
            return null;
        }

        $isSelfClass = in_array($site->class->toLowerString(), ['self', 'static'], true);
        $calledClass = $isSelfClass ? $className : CodebaseTree::resolvedNameOf($site->class);

        if ($site instanceof New_) {
            return CallTargetReader::targetOf($calledClass, CallTargetReader::CONSTRUCTOR);
        }

        if ($site->name instanceof Identifier) {
            return CallTargetReader::targetOf($calledClass, $site->name->toString());
        }

        return null;
    }

    /**
     * The method a call on an object reaches: on $this the class it is written in, which a trait does not hold; on
     * another object the class the tree gives, or the nearest class above it that declares the method.
     */
    private function methodCallTargetOf(MethodCall $site, ClassLike $class, string $className): string|null
    {
        /** @var Identifier $name */
        $name = $site->name;
        $isInstanceCall = $site->var instanceof Variable && $site->var->name === 'this';

        if ($isInstanceCall) {
            if ($class instanceof Trait_) {
                return null;
            }

            return CallTargetReader::targetOf($className, $name->toString());
        }

        $type = $this->valueTypes->typeOf($site->var);
        $declaring = $type === null ? null : $this->declaringClassOf($type, $name->toString()) ?? $type;

        if ($declaring === null) {
            return null;
        }

        return CallTargetReader::targetOf($declaring, $name->toString());
    }

    /**
     * The class, or the nearest class above it, that declares the method; none when the tree holds no such method.
     */
    private function declaringClassOf(string $className, string $methodName): string|null
    {
        $family = [
            $className,
            ...$this->types->ancestorsOf($className),
        ];

        foreach ($family as $declaringName) {
            if ($this->tree->classDeclaration($declaringName)?->getMethod($methodName) !== null) {
                return $declaringName;
            }
        }

        return null;
    }

    /**
     * Whether the node is a call of a named method on an object other than $this.
     */
    private static function isObjectCall(Node $node): bool
    {
        $isInstanceCall = $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this';

        return $node instanceof MethodCall && $node->name instanceof Identifier && ! $isInstanceCall;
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
     * Whether the array holds two items without keys as a callable does: an object or a class first, then the name of
     * a method.
     */
    private static function isPair(Array_ $array): bool
    {
        $items = $array->items;
        $isTwoValues = count($items) === 2 && $items[0]->key === null && $items[1]->key === null && ! $items[0]->unpack;

        return $isTwoValues && self::isCallableHolder($items[0]->value) && $items[1]->value instanceof String_;
    }

    /**
     * Whether the value can stand first in a callable pair: an object or a class constant, never a literal or a list,
     * as the project names a class by its ::class constant.
     */
    private static function isCallableHolder(Node $value): bool
    {
        return ! $value instanceof Scalar && ! $value instanceof Array_;
    }

    /**
     * Notes a call the tree could not tie to a method against each indexed method it may reach.
     */
    private function noteUntiedCall(TreeFile $file, Node $site): void
    {
        $line = $site->getStartLine();
        $location = "{$file->path}:{$line}";
        $namedTarget = self::namedTargetOf($site);

        if ($namedTarget !== null && isset($this->methods[$namedTarget])) {
            $this->untiedCalls[$namedTarget] ??= "called outside a class it can follow at {$location}";

            return;
        }

        $word = self::siteWordOf($site);

        foreach ($word === null ? [] : $this->methodsByWord[$word] ?? [] as $method) {
            if (self::canReach($site, $method)) {
                $this->untiedCalls[$method->target()] ??= "called or named where the tool cannot follow it at {$location}";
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

        $className = CodebaseTree::resolvedNameOf($site->class);

        if ($site instanceof New_) {
            return CallTargetReader::targetOf($className, CallTargetReader::CONSTRUCTOR);
        }

        if ($site->name instanceof Identifier) {
            return CallTargetReader::targetOf($className, $site->name->toString());
        }

        return null;
    }

    /**
     * The word in small letters a call or a callable writes for the method it reaches: the short name of the class for
     * a new, else the method's name; none when it names none.
     */
    private static function siteWordOf(Node $site): string|null
    {
        $isMethodCall = $site instanceof MethodCall || $site instanceof NullsafeMethodCall || $site instanceof StaticCall;

        return match (true) {
            $site instanceof New_ => self::newWordOf($site),
            $isMethodCall && $site->name instanceof Identifier => $site->name->toLowerString(),
            $site instanceof Array_ && $site->items[1]->value instanceof String_ => strtolower($site->items[1]->value->value),
            $site instanceof String_ => strtolower(Str::afterLast($site->value, '::')),
            default => null,
        };
    }

    /**
     * The short name in small letters of the class a new makes, the class it is written in for new self and new
     * static; none for a class named by a value.
     */
    private static function newWordOf(New_ $site): string|null
    {
        if (! $site->class instanceof Name) {
            return null;
        }

        $isSelfClass = in_array($site->class->toLowerString(), ['self', 'static'], true);
        $className = $isSelfClass ? TreeMethod::classOf($site)?->name?->toLowerString() : null;

        if ($isSelfClass) {
            return $className;
        }

        return strtolower($site->class->getLast());
    }

    /**
     * Whether a call or name the tree did not tie may reach the method: a callable pair naming it, a callable text
     * naming its class and name, a static call on a class named by a value or by self, static or parent in a trait, a
     * call on an object written in the method's class or in a trait, or a call of a public method on an object the tree
     * cannot type.
     */
    private static function canReach(Node $site, TreeMethod $method): bool
    {
        $class = TreeMethod::classOf($site);
        $isInTrait = $class instanceof Trait_;

        return match (true) {
            $site instanceof Array_ => true,
            $site instanceof String_ => ltrim(Str::beforeLast($site->value, '::'), '\\') === $method->className,
            $site instanceof StaticCall => ! $site->class instanceof Name || ($isInTrait && $site->class->isSpecialClassName()),
            default => $isInTrait || $class === $method->class || (self::isObjectCall($site) && $method->method->isPublic()),
        };
    }
}
