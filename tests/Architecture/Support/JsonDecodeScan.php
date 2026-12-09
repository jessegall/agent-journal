<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Shell\Attributes\DecodesAnyJson;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each json_decode of a file and, when its result is handed straight to a static call, the class and method that
 * take it: Data::from(json_decode(...)) reads as ['class' => Data, 'method' => 'from']; 'marked' names the
 * Class::method around it when that method carries #[DecodesAnyJson].
 *
 * @extends ArchitectureValidator<array{line: int, class: string|null, method: string|null, marked: string|null}>
 */
final readonly class JsonDecodeScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'json-decodes-3';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\FuncCall::class) as $call) {
            if (! $call->name instanceof Node\Name || $call->name->toLowerString() !== 'json_decode') {
                continue;
            }

            $argument = $call->getAttribute('parent');
            $receivingCall = $argument instanceof Node\Arg ? $argument->getAttribute('parent') : null;
            $isStatic = $receivingCall instanceof Expr\StaticCall
                && $receivingCall->class instanceof Node\Name
                && $receivingCall->name instanceof Node\Identifier;

            $results[] = [
                'line' => $call->getStartLine(),
                'class' => $isStatic ? self::classOf($receivingCall->class, $call) : null,
                'method' => $isStatic ? $receivingCall->name->toString() : null,
                'marked' => self::markedMethod($call),
            ];
        }

        return $results;
    }

    /**
     * The class a static call names, its enclosing class for self or static.
     */
    private static function classOf(Node\Name $name, Node $call): string
    {
        if (! in_array($name->toLowerString(), ['self', 'static'], true)) {
            return $name->toString();
        }

        $class = DeclaredTypeReader::enclosing($call, Node\Stmt\ClassLike::class);

        return $class?->namespacedName?->toString() ?? $name->toString();
    }

    /**
     * The Class::method holding the call, when that method carries #[DecodesAnyJson].
     */
    private static function markedMethod(Node $node): string|null
    {
        $method = $node->getAttribute('parent');

        while ($method instanceof Node && ! $method instanceof Node\Stmt\ClassMethod) {
            $method = $method->getAttribute('parent');
        }

        if (! $method instanceof Node\Stmt\ClassMethod) {
            return null;
        }

        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === DecodesAnyJson::class) {
                    $class = $method->getAttribute('parent');

                    return ($class instanceof Node\Stmt\ClassLike && $class->namespacedName !== null
                        ? $class->namespacedName->toString() : '').'::'.$method->name->toString();
                }
            }
        }

        return null;
    }
}
