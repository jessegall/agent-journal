<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The calls of a file to the methods the given transitions name, each with its line, the class and method it stands
 * in, and the receiver's class where the code shows it.
 *
 * @phpstan-type TransitionCall array{line: int, type: string, site: string, method: string, receiver: string|null}
 *
 * @extends ArchitectureValidator<TransitionCall>
 */
final readonly class TransitionCallScan extends ArchitectureValidator
{
    /**
     * The origins of a receiver whose class the code shows.
     */
    private const array SHOWN_CLASSES = [
        ReceiverOrigin::Itself,
        ReceiverOrigin::NewRecord,
        ReceiverOrigin::SameClass,
        ReceiverOrigin::OtherClass,
        ReceiverOrigin::OtherQuery,
    ];

    /**
     * @param  list<string>  $transitions  each transition as Class::method
     */
    public function __construct(private array $transitions) {}

    /**
     * The transition of the list the call runs, read from the receiver's class; a receiver whose class the code does
     * not show runs none, since a method name alone is shared by many classes.
     *
     * @param  TransitionCall  $call
     * @param  list<string>  $transitions
     */
    public static function transitionOf(array $call, array $transitions): string|null
    {
        $receiver = $call['receiver'];

        if ($receiver === null || self::isNoModel($receiver)) {
            return null;
        }

        $receiverName = ModelWriteScan::shortName($receiver);

        foreach ($transitions as $transition) {
            [$class, $method] = explode('::', $transition) + [1 => ''];

            if ($method === $call['method'] && $receiverName === $class) {
                return $transition;
            }
        }

        return null;
    }

    public function key(): string
    {
        return 'transition-calls-1-'.md5(implode(',', $this->transitions));
    }

    /**
     * @return list<TransitionCall>
     */
    public function collect(ParsedFile $file): array
    {
        $methods = array_unique(
            array_map(fn (string $transition) => explode('::', $transition)[1] ?? '', $this->transitions),
        );
        $calls = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            $name = $type->namespacedName?->toString();

            if ($name === null) {
                continue;
            }

            foreach ($type->getMethods() as $method) {
                $receivers = MethodReceiverReader::of($name, false, $method);

                foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expr\CallLike::class) as $call) {
                    $called = self::calledMethodOf($call);

                    if ($called !== null && in_array($called, $methods, true)) {
                        $calls[] = [
                            'line' => $call->getStartLine(),
                            'type' => $name,
                            'site' => ModelWriteScan::shortName($name).'::'.$method->name->toString(),
                            'method' => $called,
                            'receiver' => self::receiverClassOf($call, $receivers),
                        ];
                    }
                }
            }
        }

        return $calls;
    }

    private static function calledMethodOf(Expr\CallLike $call): string|null
    {
        $isCall = $call instanceof Expr\MethodCall
            || $call instanceof Expr\NullsafeMethodCall
            || $call instanceof Expr\StaticCall;

        return $isCall && $call->name instanceof Node\Identifier ? $call->name->toString() : null;
    }

    private static function receiverClassOf(Expr\CallLike $call, MethodReceiverReader $receivers): string|null
    {
        if ($call instanceof Expr\StaticCall) {
            $class = $call->class instanceof Node\Name ? $call->class->toString() : null;

            return $class !== null && $receivers->isSameClass($class) ? $receivers->type : $class;
        }

        if (! $call instanceof Expr\MethodCall && ! $call instanceof Expr\NullsafeMethodCall) {
            return null;
        }

        $receiver = $receivers->receiverOf($call->var);

        return in_array($receiver->origin, self::SHOWN_CLASSES, true) ? $receiver->class : null;
    }

    /**
     * Whether the receiver is a class that is no Eloquent model, such as a page named like one.
     */
    private static function isNoModel(string $receiver): bool
    {
        return ParsedFile::isLoadable($receiver) && ! ParsedFile::reflectionOf($receiver)->isSubclassOf(Model::class);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
