<?php

declare(strict_types=1);

namespace App\States\Declarations;

use App\States\AgentState;
use App\States\Behaviors\Behavior;
use App\States\Exceptions\BehaviorDeclarationUnreadable;
use App\Support\Files\Contracts\Files;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\ReflectedMethod;
use PhpParser\Error;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

final class BehaviorTypes
{
    public function __construct(private readonly ReflectorFactory $reflectors, private readonly Files $files) {}

    /**
     * @var array<string, list<class-string<Behavior>>>
     */
    private array $byMethod = [];

    /**
     * @param  class-string<AgentState>  $state
     * @return list<class-string<Behavior>>
     */
    public function of(string $state): array
    {
        $method = $this->reflectors->make($state)->method('behaviors');
        $owner = $method->declaringClass()->name();
        $key = $owner.'::behaviors';

        return $this->byMethod[$key] ??= $this->declaredBy($method);
    }

    /**
     * @return list<class-string<Behavior>>
     */
    private function declaredBy(ReflectedMethod $method): array
    {
        $owner = $method->declaringClass()->name();
        $path = $method->fileName()->getOrThrow(BehaviorDeclarationUnreadable::missingSource($owner));
        $file = $this->files->filePathOf($path);
        $source = $this->files->codeFile($file);

        $parser = new ParserFactory()->createForNewestSupportedVersion();
        $traverser = new NodeTraverser(new NameResolver());

        try {
            $nodes = $parser->parse($source);
            $resolved = $traverser->traverse($nodes ?? []);
        } catch (Error $failure) {
            throw BehaviorDeclarationUnreadable::malformedSource($owner, $failure);
        }

        $finder = new NodeFinder();
        $methods = $finder->findInstanceOf($resolved, ClassMethod::class);

        foreach ($methods as $candidate) {
            if ($candidate->name->toString() === 'behaviors'
                && $candidate->name->getStartLine() === $method->startLine()) {
                return $this->constructions($candidate, $finder);
            }
        }

        throw BehaviorDeclarationUnreadable::missingMethod($owner);
    }

    /**
     * @return list<class-string<Behavior>>
     */
    private function constructions(ClassMethod $method, NodeFinder $finder): array
    {
        $classes = [];

        $statements = $method->getStmts();

        if ($statements === null) {
            return [];
        }

        $constructions = $finder->findInstanceOf($statements, New_::class);

        foreach ($constructions as $construction) {
            if (! $construction->class instanceof Name) {
                continue;
            }

            $class = $construction->class->toString();

            if ($this->reflectors->isSubclassOf($class, Behavior::class)) {
                $classes[] = $class;
            }
        }

        return array_values(array_unique($classes));
    }
}
