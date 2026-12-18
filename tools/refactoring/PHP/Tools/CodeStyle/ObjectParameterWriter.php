<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\UnpackedObjectValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what UnpackedObjectValidator finds: the private method takes the object in place of its properties, reads
 * each property where it read the parameter, and every call hands it the object. One whose object has no declared
 * type at the first call, or whose name the method already uses, is listed on the error output instead.
 */
final class ObjectParameterWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->passObjects(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[ReadsEveryFile('any private method of any class may take the properties of one object')]
    private function passObjects(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                foreach (UnpackedObjectValidator::unpackingsIn($class) as $unpacking) {
                    $this->passObject($file, $unpacking['method'], $unpacking['positions'], $unpacking['calls']);
                }
            }
        }
    }

    /**
     * Has one method take the object whose properties fill the places.
     *
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @param  list<int>  $positions
     * @param  list<MethodCall|StaticCall>  $calls
     */
    private function passObject(TreeFile $file, ClassMethod $method, array $positions, array $calls): void
    {
        $first = $calls[0]->getArgs()[$positions[0]]->value;
        $name = (string) UnpackedObjectValidator::rootOf($first);
        $type = self::declaredTypeOf($calls[0], $name);

        if ($type === null || self::usesName($method, $name)) {
            fwrite(STDERR, "{$file->path}:{$method->getStartLine()}\tno declared type for \${$name}, or the name is taken: fix by hand\n");

            return;
        }

        $reads = [];

        foreach ($positions as $position) {
            $reads[self::nameOf($method->params[$position])] = $calls[0]->getArgs()[$position]->value;
        }

        self::readPropertiesIn($method, $reads, $name);
        self::dropParameterTags($method, array_keys($reads));
        self::replaceParameters($method, $positions, new Param(new Variable($name), null, clone $type));

        foreach ($calls as $call) {
            $object = UnpackedObjectValidator::rootOf($call->getArgs()[$positions[0]]->value);

            self::replaceArguments($call, $positions, new Arg(new Variable((string) $object)));
        }

        $file->markChanged();
    }

    /**
     * The declared type of the variable at the call: a parameter of the function the call stands in.
     */
    private static function declaredTypeOf(Node $call, string $name): Node|null
    {
        for ($parent = $call->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof FunctionLike) {
                foreach ($parent->getParams() as $parameter) {
                    if ($parameter->var instanceof Variable && $parameter->var->name === $name) {
                        return $parameter->type;
                    }
                }

                return null;
            }
        }

        return null;
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * Whether the method already uses the name, as a parameter or a variable.
     */
    private static function usesName(ClassMethod $method, string $name): bool
    {
        $finder = new NodeFinder();

        return $finder->findFirst([
            ...$method->params,
            ...($method->stmts ?? []),
        ], static fn (Node $node): bool => $node instanceof Variable && $node->name === $name) !== null;
    }

    /**
     * Reads each property from the object where the method read the parameter it filled.
     *
     * @param  ClassMethod  $method
     * @param  array<string, Expr>  $reads  the property read, by the parameter it filled
     * @param  string  $name
     */
    private static function readPropertiesIn(ClassMethod $method, array $reads, string $name): void
    {
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($method->stmts ?? [], Variable::class) as $variable) {
            $read = is_string($variable->name) ? $reads[$variable->name] ?? null : null;

            if ($read !== null) {
                self::replace($variable, self::withRoot(clone $read, $name));
            }
        }
    }

    /**
     * The property read with its root variable named for the method's new parameter.
     */
    private static function withRoot(Expr $read, string $name): Expr
    {
        $node = $read;

        while ($node instanceof Expr\PropertyFetch || $node instanceof Expr\NullsafePropertyFetch) {
            if ($node->var instanceof Variable) {
                $node->var = new Variable($name);

                break;
            }

            $node->var = clone $node->var;

            $node = $node->var;
        }

        return $read;
    }

    /**
     * Drops the @param lines of the parameters the object takes the place of.
     *
     * @param  ClassMethod  $method
     * @param  list<string>  $names
     */
    private static function dropParameterTags(ClassMethod $method, array $names): void
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $lines = explode("\n", $comment->getText());
        $kept = array_values(array_filter($lines, static fn (string $line): bool => ! self::tagsAny($line, $names)));
        $closing = count($kept) - 1;
        $isBlankBeforeClosing = $closing > 0 && trim($kept[$closing - 1]) === '*';

        if ($isBlankBeforeClosing) {
            array_splice($kept, $closing - 1, 1);
        }

        $method->setDocComment(new Doc(implode("\n", $kept)));
    }

    /**
     * Whether the doc comment line is the @param tag of one of the parameters.
     *
     * @param  string  $line
     * @param  list<string>  $names
     * @return bool
     */
    private static function tagsAny(string $line, array $names): bool
    {
        foreach ($names as $name) {
            if (preg_match('/@param\s.*\$'.preg_quote($name, '/').'\b/', $line) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Puts the one parameter in the first of the places and drops the others.
     *
     * @param  ClassMethod  $method
     * @param  list<int>  $positions
     * @param  Param  $object
     */
    private static function replaceParameters(ClassMethod $method, array $positions, Param $object): void
    {
        $kept = [];

        foreach ($method->params as $position => $parameter) {
            if ($position === $positions[0]) {
                $kept[] = $object;
            } elseif (! in_array($position, $positions, true)) {
                $kept[] = $parameter;
            }
        }

        $method->params = $kept;
    }

    /**
     * Puts the one argument in the first of the places and drops the others.
     *
     * @param  MethodCall|StaticCall  $call
     * @param  list<int>  $positions
     * @param  Arg  $object
     */
    private static function replaceArguments(MethodCall|StaticCall $call, array $positions, Arg $object): void
    {
        $kept = [];

        foreach ($call->args as $position => $argument) {
            if ($position === $positions[0]) {
                $kept[] = $object;
            } elseif (! in_array($position, $positions, true)) {
                $kept[] = $argument;
            }
        }

        $call->args = $kept;

        $call->setAttribute('origNode', null);
    }

    /**
     * Puts the new node where the old one stood in its parent, and has the parent printed afresh.
     */
    private static function replace(Node $old, Node $new): void
    {
        $parent = $old->getAttribute('parent');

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

        $parent->setAttribute('origNode', null);
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a private method handed properties of one object takes the object.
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
                        'a private method handed properties of one object takes the object and reads them itself',
                        new ObjectParameterWriter(),
                        [
                            'tests/Fixtures/RefactorTools/UnpackedObjects/NoteWriter.php',
                        ],
                    ),
                ];
            }
        };
    }
}
