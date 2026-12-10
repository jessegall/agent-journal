<?php

declare(strict_types=1);

namespace App\Deprecated\States\Declarations;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Exceptions\BehaviourDeclarationUnreadable;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedMethod;
use PhpParser\Error;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * @deprecated
 */
final class BehaviourTypeRegistry
{
    /**
     * @var array<string, list<class-string<Behaviour>>>
     */
    private array $byMethod = [];

    public function __construct(private readonly ReflectorFactory $reflectors, private readonly FileService $files) {}

    /**
     * @param  class-string<AgentState>  $state
     * @return list<class-string<Behaviour>>
     */
    public function of(string $state): array
    {
        $method = $this->reflectors->make($state)->method('behaviours');
        $owner = $method->declaringClass()->name();
        $key = $owner.'::behaviors';

        return $this->byMethod[$key] ??= $this->declaredBy($method);
    }

    /**
     * @return list<class-string<Behaviour>>
     */
    private function declaredBy(ReflectedMethod $method): array
    {
        $owner = $method->declaringClass()->name();
        $path = $method->fileName()->getOrThrow(BehaviourDeclarationUnreadable::missingSource($owner));
        $file = $this->files->filePathOf($path);
        $source = $this->files->codeFile($file);

        $parser = new ParserFactory()->createForNewestSupportedVersion();
        $traverser = new NodeTraverser(new NameResolver());

        try {
            $nodes = $parser->parse($source) ?? throw BehaviourDeclarationUnreadable::missingSource($owner);
            $resolved = $traverser->traverse($nodes);
        } catch (Error $failure) {
            throw BehaviourDeclarationUnreadable::malformedSource($owner, $failure);
        }

        $finder = new NodeFinder();
        $methods = $finder->findInstanceOf($resolved, ClassMethod::class);

        foreach ($methods as $candidate) {
            if ($this->isDeclaredBehavioursMethod($candidate, $method)) {
                return $this->instantiations($candidate, $finder);
            }
        }

        throw BehaviourDeclarationUnreadable::missingMethod($owner);
    }

    /**
     * @return list<class-string<Behaviour>>
     */
    private function instantiations(ClassMethod $method, NodeFinder $finder): array
    {
        $classes = [];

        $statements = $method->getStmts();

        if ($statements === null) {
            return [];
        }

        $made = $finder->findInstanceOf($statements, New_::class);

        foreach ($made as $instantiation) {
            if (! $this->hasNamedBehaviourType($instantiation)) {
                continue;
            }

            $class = $instantiation->class->toString();

            if ($this->reflectors->isSubclassOf($class, Behaviour::class)) {
                $classes[] = $class;
            }
        }

        return array_values(array_unique($classes));
    }

    private function isDeclaredBehavioursMethod(
        ClassMethod $candidate,
        ReflectedMethod $method,
    ): bool {
        return $candidate->name->toString() === 'behaviours'
            && $candidate->name->getStartLine() === $method->startLine();
    }

    /** @phpstan-assert-if-true Name $instantiation->class */
    private function hasNamedBehaviourType(New_ $instantiation): bool
    {
        return $instantiation->class instanceof Name;
    }
}
