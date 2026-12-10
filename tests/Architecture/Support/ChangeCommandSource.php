<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\EntryPath;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Str;
use PhpParser\Builder\Param;
use PhpParser\BuilderFactory;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use Tools\Refactoring\PHP\Support\DocumentationComment;

/**
 * The code of a child command written for a model change, and of its handler, as statements ready to be added to the
 * tree: the command holds the receiver's id and the change's arguments, and its handler makes the one change.
 */
final class ChangeCommandSource
{
    /**
     * The statements of the command's file: the strict types line, then its namespace.
     *
     * @return list<Stmt>
     */
    public static function commandFile(
        string $namespace,
        string $name,
        string $model,
        ReflectionMethod $change,
        string $callers,
        string $base,
    ): array {
        $factory = new BuilderFactory();
        $receiverId = lcfirst(class_basename($model)).'Id';
        $constructor = $factory->method('__construct')->makePublic()
            ->addParam($factory->param($receiverId)->setType('string')->makePublic());

        foreach (array_filter($change->getParameters(), self::isNoTime(...)) as $parameter) {
            $constructor->addParam(self::parameterOf($factory, $parameter)->makePublic());
        }

        $document = DocumentationComment::of(self::sentenceOf($change, $model).". Only {$callers} run it.", [
            '@extends' => class_basename($base).'<void>',
        ]);
        $class = $factory->class("{$name}Command")->makeFinal()->makeReadonly()->extend(class_basename($base))
            ->setDocComment($document)->addStmt($constructor);

        return self::fileOf($factory->namespace($namespace)->addStmt($factory->use($base))->addStmt($class)->getNode());
    }

    /**
     * The statements of the handler's file: it reads the model through its resolver, with the scopes the callers share,
     * and makes the change.
     *
     * @param  list<Node\Attribute>  $scopes
     * @param  list<string>  $scopeImports  the classes the scopes name
     * @return list<Stmt>
     */
    public static function handlerFile(
        string $namespace,
        string $name,
        string $model,
        string $resolver,
        ReflectionMethod $change,
        array $scopes,
        array $scopeImports,
    ): array {
        $factory = new BuilderFactory();
        $variable = lcfirst(class_basename($model));
        $resolverShort = class_basename($resolver);
        $arguments = array_map(self::argumentOf(...), $change->getParameters());
        $resolved = new Expr\MethodCall(new Expr\PropertyFetch(new Expr\Variable('this'), $variable), 'resolve');
        $resolverProperty = $factory->param($variable)->setType($resolverShort)->makePrivate()
            ->addAttribute($factory->attribute('Bind'))->addAttribute($factory->attribute('Lock'));

        foreach ($scopes as $scope) {
            $resolverProperty->addAttribute($scope);
        }

        $handle = $factory->method('handle')->makePublic()
            ->addParam($factory->param('command')->setType("{$name}Command"))->setReturnType('void')
            ->addStmt(new Expr\Assign(new Expr\Variable($variable), $resolved))
            ->addStmt(new Expr\MethodCall(new Expr\Variable($variable), $change->getName(), $arguments));
        $constructor = $factory->method('__construct')->makePublic()->addParam($resolverProperty)
            ->setDocComment(DocumentationComment::of('', ['@param' => "{$resolverShort}<".class_basename($model)."> \${$variable}"]));
        $summary = 'Makes the one change of the '.self::wordsOf($model).' its command names.';
        $class = $factory->class("{$name}Handler")->makeFinal()->makeReadonly()->implement('CommandHandler')
            ->setDocComment(DocumentationComment::of($summary, []))
            ->addStmt($constructor)->addStmt($handle);
        $imports = [CommandHandler::class, $model, $resolver, EntryPath::class, Lock::class, ...$scopeImports];
        $node = $factory->namespace($namespace);

        foreach (array_unique($imports) as $import) {
            $node->addStmt($factory->use($import));
        }

        return self::fileOf($node->addStmt($class)->getNode());
    }

    public static function isTime(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        return $type instanceof ReflectionNamedType && is_a($type->getName(), DateTimeInterface::class, true);
    }

    public static function isNoTime(ReflectionParameter $parameter): bool
    {
        return ! self::isTime($parameter);
    }

    /**
     * @return list<Stmt>
     */
    private static function fileOf(Node $namespace): array
    {
        $strictTypes = new Stmt\Declare_([new Node\DeclareItem('strict_types', new Node\Scalar\Int_(1))]);

        return [$strictTypes, $namespace];
    }

    /**
     * What the handler passes for a parameter of the change: the command's value, or now for a time, which a command
     * does not carry.
     */
    private static function argumentOf(ReflectionParameter $parameter): Node\Arg
    {
        if (self::isTime($parameter)) {
            return new Node\Arg(new Expr\StaticCall(new Node\Name\FullyQualified(CarbonImmutable::class), 'now'));
        }

        return new Node\Arg(new Expr\PropertyFetch(new Expr\Variable('command'), $parameter->getName()));
    }

    private static function parameterOf(BuilderFactory $factory, ReflectionParameter $parameter): Param
    {
        $built = $factory->param($parameter->getName());
        $type = $parameter->getType();

        if ($type !== null) {
            $built->setType(self::typeCodeOf($type));
        }

        if ($parameter->isDefaultValueAvailable()) {
            $built->setDefault($parameter->getDefaultValue());
        }

        return $built;
    }

    /**
     * What the change does, from its name: "Ends the turn of one agent session" for endTurn on AgentSession.
     */
    private static function sentenceOf(ReflectionMethod $change, string $model): string
    {
        $words = explode(' ', Str::of($change->getName())->snake(' ')->toString());
        $verb = ucfirst(array_shift($words)).'s';
        $record = 'one '.self::wordsOf($model);

        if ($words === []) {
            return "{$verb} {$record}";
        }

        return "{$verb} the ".implode(' ', $words)." of {$record}";
    }

    private static function wordsOf(string $model): string
    {
        return Str::of(class_basename($model))->snake(' ')->toString();
    }

    private static function typeCodeOf(ReflectionType $type): string
    {
        if ($type instanceof ReflectionNamedType) {
            $name = $type->getName();
            $code = $type->isBuiltin() ? $name : '\\'.$name;

            if ($type->allowsNull() && $name !== 'mixed' && $name !== 'null') {
                return "{$code}|null";
            }

            return $code;
        }

        return (string) $type;
    }
}
