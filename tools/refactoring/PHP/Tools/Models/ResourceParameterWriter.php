<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\HandedModelValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\ArgumentReorderer;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\ResourceTypeMap;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what HandedModelValidator finds: the parameter takes the model's Resource and each call hands over
 * asResource(). Run api-resources after it in the same line: it makes each read of the parameter read the Resource and
 * drops a conversion of what is a Resource already. A method with a call it cannot follow is listed instead.
 */
final class ResourceParameterWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeResourceParameters(...), UnusedImportDropper::class];
    }

    /**
     * Types every found parameter as its model's Resource and converts what its calls hand over.
     */
    #[AllowsEveryFile('any class may take a model')]
    private function writeResourceParameters(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $resources = ResourceTypeMap::of($tree);
        $found = [];

        foreach ($tree->files() as $file) {
            foreach (HandedModelValidator::parametersIn(
                $file->statements,
                $types->isBelow(...),
            ) as [$class, $node, $parameter, $model]) {
                $found[] = [new TreeMethod($file, $class, (string) $class->namespacedName, $node), $parameter, $model];
            }
        }

        if ($found === []) {
            return;
        }

        $methods = array_column($found, 0);
        $calls = MethodCallIndex::of($tree, $methods, TreeNodeIndex::of($tree, MethodCallIndex::CALL_SITES));

        foreach ($found as [$method, $parameter, $model]) {
            if (isset($resources->resources[$model])) {
                self::writeParameter($method, $parameter, [$model, $resources->resources[$model]], $calls);
            }
        }
    }

    /**
     * Types the parameter as the Resource at the method and converts the model at its calls, or lists why it cannot.
     *
     * @param  TreeMethod  $method
     * @param  Param  $parameter
     * @param  array{string, string}  $names  the full names of the model and its Resource
     * @param  MethodCallIndex  $calls
     * @return void
     */
    private static function writeParameter(
        TreeMethod $method,
        Param $parameter,
        array $names,
        MethodCallIndex $calls,
    ): void {
        $found = $calls->callsOf($method->target());
        $sites = array_column($found, 1);
        $reason = $calls->untiedReasonOf($method->target());

        if ($reason !== null || ! ArgumentReorderer::arePlain($sites)) {
            $reason ??= 'called with a list of arguments or as a callable';

            fwrite(
                STDERR,
                "{$method->file->path}:{$parameter->getStartLine()}\t{$method->target()} is {$reason}: fix by hand\n",
            );

            return;
        }

        $position = (int) array_search($parameter, $method->method->params, true);
        $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : null;

        self::typeParameter($method, $parameter, ...$names);

        foreach ($found as [$file, $call]) {
            $argument = self::argumentAt($call->getArgs(), $position, $name);

            if ($argument !== null) {
                $file->replace($argument->value, new MethodCall($argument->value, 'asResource'));
            }
        }
    }

    /**
     * Names the Resource in place of the model as the parameter's type and on the method's doc lines.
     */
    private static function typeParameter(TreeMethod $method, Param $parameter, string $model, string $resource): void
    {
        $file = $method->file;
        $short = ClassNameText::shortName($resource);
        $comment = $method->method->getDocComment()?->getText();

        $parameter->type = new Name($short, ['resolvedName' => new FullyQualified($resource)]);

        $file->markChanged();

        if (! $file->sharesNamespaceWith($resource)) {
            $file->import($resource);
        }

        if ($comment !== null) {
            $written = DocumentationComment::withTypeNames($comment, self::documentedNameOf($file, $model, $short, ?));

            $method->method->setDocComment(new Doc($written));
        }
    }

    /**
     * The name a doc line gives the type: the Resource's for the model, any other as it stands.
     */
    private static function documentedNameOf(TreeFile $file, string $model, string $resource, string $name): string
    {
        if ($file->fullNameOf($name) === $model) {
            return $resource;
        }

        return $name;
    }

    /**
     * The argument that fills the parameter: the one named for it, or the one in its place.
     *
     * @param  array<Arg>  $arguments
     * @param  int  $position
     * @param  string|null  $name
     * @return Arg|null
     */
    private static function argumentAt(array $arguments, int $position, string|null $name = null): Arg|null
    {
        $named = array_find(
            $arguments,
            static fn (Arg $argument): bool => $argument->name !== null && $argument->name->toString() === $name,
        );

        $placed = $arguments[$position] ?? null;

        return $named ?? ($placed?->name === null ? $placed : null);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a reader that takes a model takes its Resource, in its doc lines and its own private method too, and each call hands it over',
                        new ResourceParameterWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ResourceParameters/Lamp.php',
                            'tests/Fixtures/RefactorTools/ResourceParameters/LampResource.php',
                            'tests/Fixtures/RefactorTools/ResourceParameters/LampReader.php',
                            'tests/Fixtures/RefactorTools/ResourceParameters/LampPrinter.php',
                        ],
                    ),
                ];
            }
        };
    }
}
