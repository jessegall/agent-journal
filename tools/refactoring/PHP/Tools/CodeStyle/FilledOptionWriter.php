<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\FilledOptionValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what FilledOptionValidator finds: the parameter takes the type its doc comment names inside Option<...>, each
 * call drops its Some, a get() or getOrElse() read reads the value, and any other read wraps it in a Some again. One
 * whose doc comment names no such type is listed on the error output instead.
 */
final class FilledOptionWriter extends RefactorTool
{
    /**
     * The reads of an Option that give its value, which the plain value replaces whole.
     */
    private const array VALUE_READS = [
        'get',
        'getOrElse',
        'getOrCall',
        'getOrThrow',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writePlainValues(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function writePlainValues(CodebaseTree $tree): void
    {
        $facts = [];

        foreach ($tree->files(['Option', 'Some']) as $file) {
            array_push($facts, ...FilledOptionValidator::parametersIn($file->path, $file->statements));
            array_push($facts, ...FilledOptionValidator::callsIn($file->statements));
        }

        foreach (FilledOptionValidator::filledOf($facts) as $filled) {
            $this->writePlainValue($tree, $filled['target'], $filled['position'], $filled['name']);
        }
    }

    /**
     * Makes one parameter the plain value: its declaration, every call and every read.
     */
    private function writePlainValue(CodebaseTree $tree, string $target, int $position, string $name): void
    {
        [$className, $methodName] = explode('::', $target);
        $declaration = $this->declarationOf($tree, $className, $methodName);

        if ($declaration === null) {
            return;
        }

        [$file, $method] = $declaration;
        $parameter = $method->params[$position];
        $plainType = self::plainTypeOf($method, $name);

        if ($plainType === null) {
            fwrite(STDERR, "{$file->path}:{$parameter->getStartLine()}\tno type inside Option<...> in the doc comment: fix by hand\n");

            return;
        }

        $parameter->type = $plainType['node'];

        self::retypeParameterLine($method, $name, $plainType['text']);

        $file->markChanged();

        $callWords = [
            $method->name->toString(),
            new Name($className)->getLast(),
        ];

        foreach ($tree->files($callWords) as $each) {
            $isChanged = self::unwrapCallsIn($each, $className, $methodName, $position, $name);
            $isRead = self::rewriteReadsIn($each, $className, $method, $parameter, $name);

            if ($isChanged || $isRead) {
                $each->markChanged();
            }
        }
    }

    /**
     * The file and method that declare the target.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $className
     * @param  string  $methodName
     * @return array{TreeFile, ClassMethod}|null
     */
    private function declarationOf(CodebaseTree $tree, string $className, string $methodName): array|null
    {
        foreach ($tree->files(new Name($className)->getLast()) as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                if ($class->namespacedName?->toString() !== $className) {
                    continue;
                }

                foreach ($class->getMethods() as $method) {
                    if (strtolower($method->name->toString()) === $methodName) {
                        return [
                            $file,
                            $method,
                        ];
                    }
                }
            }
        }

        return null;
    }

    /**
     * The type the doc comment names inside Option<...> for the parameter, as a node and as text; null for none.
     *
     * @param  ClassMethod  $method
     * @param  string  $name
     * @return array{node: Name|Node\Identifier, text: string}|null
     */
    private static function plainTypeOf(ClassMethod $method, string $name): array|null
    {
        $comment = $method->getDocComment()?->getText() ?? '';
        $pattern = '/@param\s+Option<([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)>\s+\$'.preg_quote($name, '/').'\b/';

        if (preg_match($pattern, $comment, $match) !== 1) {
            return null;
        }

        $text = $match[1];
        $isBuiltIn = in_array(strtolower($text), ['string', 'int', 'float', 'bool', 'array'], true);
        $node = $isBuiltIn ? new Node\Identifier($text) : self::classNameOf($method, $text);

        return [
            'node' => $node,
            'text' => $text,
        ];
    }

    /**
     * The class the short name in the doc comment stands for, as the file imports it or in the method's namespace.
     */
    private static function classNameOf(ClassMethod $method, string $text): Name
    {
        $resolved = $method->getAttribute('docNames', [])[$text] ?? null;

        if (is_string($resolved)) {
            return new FullyQualified($resolved);
        }

        return new Name($text);
    }

    /**
     * Writes the plain type in place of Option<...> in the parameter's doc comment line.
     */
    private static function retypeParameterLine(ClassMethod $method, string $name, string $text): void
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $pattern = '/(@param\s+)Option<'.preg_quote($text, '/').'>(\s+\$'.preg_quote($name, '/').'\b)/';
        $retyped = (string) preg_replace($pattern, '${1}'.$text.'${2}', $comment->getText());

        $method->setDocComment(new Doc($retyped));
    }

    /**
     * Passes the value without its Some at every call of the target in the file.
     */
    private static function unwrapCallsIn(TreeFile $file, string $className, string $methodName, int $position, string $name): bool
    {
        $isChanged = false;

        $calls = [
            ...$file->nodesOf(New_::class),
            ...$file->nodesOf(StaticCall::class),
        ];

        foreach ($calls as $call) {
            $isTarget = $call->class instanceof Name && FilledOptionValidator::resolvedOf($call->class) === $className
                && ($call instanceof New_ ? $methodName === '__construct' : $call->name instanceof Node\Identifier
                    && strtolower($call->name->toString()) === $methodName);

            if (! $isTarget || ($call instanceof StaticCall && $call->isFirstClassCallable())) {
                continue;
            }

            $argument = self::argumentAt($call->getArgs(), $position, $name);

            if ($argument !== null && self::someValueOf($argument->value) !== null) {
                $argument->value = self::someValueOf($argument->value);

                $isChanged = true;
            }
        }

        return $isChanged;
    }

    /**
     * The argument that fills the parameter: the one named for it, or the one in its place.
     *
     * @param  list<Arg>  $arguments
     * @param  int  $position
     * @param  string  $name
     * @return Arg|null
     */
    private static function argumentAt(array $arguments, int $position, string $name): Arg|null
    {
        $byPosition = [];

        foreach ($arguments as $argument) {
            if ($argument->name?->toString() === $name) {
                return $argument;
            }

            if ($argument->name === null) {
                $byPosition[] = $argument;
            }
        }

        return $byPosition[$position] ?? null;
    }

    /**
     * The value a Some made in place holds; null for anything else.
     */
    private static function someValueOf(Expr $value): Expr|null
    {
        $isSome = ($value instanceof New_ || $value instanceof StaticCall) && $value->class instanceof Name
            && FilledOptionValidator::isSomeClass($value->class);

        if ($isSome) {
            return $value->getArgs()[0]->value ?? null;
        }

        return null;
    }

    /**
     * Rewrites the reads of the parameter in the file: inside its method by its variable, elsewhere through a property
     * of an object whose type the tree names; a value read reads the value, any other read wraps it in a Some again.
     */
    private static function rewriteReadsIn(TreeFile $file, string $className, ClassMethod $method, Param $parameter, string $name): bool
    {
        $isChanged = false;
        $isPromoted = $parameter->flags !== 0;

        foreach ($file->find(static fn (Node $node): bool => $node instanceof Variable || $node instanceof PropertyFetch) as $read) {
            $isMethodVariable = $read instanceof Variable && $read->name === $name && self::functionOf($read) === $method;

            $isPropertyRead = $isPromoted && $read instanceof PropertyFetch && $read->name instanceof Node\Identifier
                && $read->name->toString() === $name && self::isObjectOf($read->var, $className);

            if (! $isMethodVariable && ! $isPropertyRead) {
                continue;
            }

            if ($read instanceof Variable && $read->getAttribute('parent') instanceof Param) {
                continue;
            }

            self::rewriteRead($file, $read);

            $isChanged = true;
        }

        return $isChanged;
    }

    /**
     * Replaces a value read of the Option with the value, and wraps any other read in a Some.
     */
    private static function rewriteRead(TreeFile $file, Expr $read): void
    {
        $holder = $read->getAttribute('parent');

        $isValueRead = $holder instanceof MethodCall && $holder->var === $read && $holder->name instanceof Node\Identifier
            && in_array($holder->name->toString(), self::VALUE_READS, true);

        if ($isValueRead) {
            self::replaceIn($holder->getAttribute('parent'), $holder, $read);

            return;
        }

        $file->import('App\\Engine\\Options\\Some');

        $wrapped = new New_(new Name('Some'), [new Arg($read)]);

        self::replaceIn($holder, $read, $wrapped);
    }

    /**
     * Puts the new node where the old one stood in its parent.
     */
    private static function replaceIn(Node $parent, Node $old, Node $new): void
    {
        foreach ($parent->getSubNodeNames() as $property) {
            if ($old === $parent->$property) {
                $parent->$property = $new;
            }

            if (is_array($parent->$property)) {
                foreach ($parent->$property as $key => $child) {
                    if ($child === $old) {
                        $parent->$property[$key] = $new;
                    }
                }
            }
        }

        $new->setAttribute('parent', $parent);
        $parent->setAttribute('origNode', null);
    }

    /**
     * Whether the expression is an object of the class: $this inside it, or a parameter typed with it.
     */
    private static function isObjectOf(Expr $object, string $className): bool
    {
        if (! $object instanceof Variable || ! is_string($object->name)) {
            return false;
        }

        $function = self::functionOf($object);

        if ($object->name === 'this') {
            $class = $function?->getAttribute('parent');

            return $class instanceof ClassLike && $class->namespacedName?->toString() === $className;
        }

        foreach ($function?->getParams() ?? [] as $parameter) {
            $isNamed = $parameter->var instanceof Variable && $parameter->var->name === $object->name;

            if ($isNamed && $parameter->type instanceof Name && FilledOptionValidator::resolvedOf($parameter->type) === $className) {
                return true;
            }
        }

        return false;
    }

    /**
     * The function or method the node stands in.
     */
    private static function functionOf(Node $node): FunctionLike|null
    {
        for ($parent = $node->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof FunctionLike) {
                return $parent;
            }
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: an Option every call fills becomes the plain value at its declaration, calls and reads.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'an Option every call fills with a Some takes the plain value, its calls and reads too',
                        new FilledOptionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/FilledOptions/Greeting.php',
                            'tests/Fixtures/RefactorTools/FilledOptions/Mailer.php',
                        ],
                    ),
                ];
            }
        };
    }
}
