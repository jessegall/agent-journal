<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Support\Reflection\Reflector;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use phpDocumentor\Reflection\DocBlock\Tags\Return_;
use phpDocumentor\Reflection\DocBlockFactory;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Types\ContextFactory;
use ReflectionMethod;

/**
 * Types each accessor's property from the @return Attribute<TGet, TSet> its method states, with the names resolved
 * against the declaring file's imports; a setter typed never leaves the property read-only.
 */
final class AccessorPropertyType implements ModelHookInterface
{
    public function run(ModelsCommand $command, Model $model): void
    {
        foreach (Reflector::of($model)->methods() as $method) {
            $reflection = new ReflectionMethod($model, $method->name());
            $types = self::accessorTypes($reflection);

            if ($types !== []) {
                $command->setProperty(Str::snake($method->name()), $types[0], true, $types[1] !== 'never');
            }
        }
    }

    /**
     * The get and set types the accessor's doc comment states, fully qualified; none for any other method.
     *
     * @return array{}|array{0: string, 1: string}
     */
    private static function accessorTypes(ReflectionMethod $method): array
    {
        $returned = $method->getReturnType();
        $comment = $method->getDocComment();
        $isAccessor = $returned instanceof \ReflectionNamedType && $returned->getName() === Attribute::class;

        if (! $isAccessor || $comment === false) {
            return [];
        }

        $context = new ContextFactory()->createFromReflector($method);
        $tags = DocBlockFactory::createInstance()->create($comment, $context)->getTagsByName('return');
        $type = $tags[0] ?? null;
        $generic = $type instanceof Return_ ? $type->getType() : null;

        if (! $generic instanceof Generic || count($generic->getTypes()) !== 2) {
            return [];
        }

        [$get, $set] = $generic->getTypes();

        return [
            (string) $get,
            (string) $set,
        ];
    }
}
