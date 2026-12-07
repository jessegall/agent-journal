<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use Attribute;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HandledBy
{
    public function __construct(public string $handler) {}

    /**
     * The declaration of a direct handler or the class a factory declares it returns.
     *
     * @param  class-string  $handler
     * @return Option<Reflector<object>>
     */
    public static function declarationOf(string $handler): Option
    {
        $type = Reflector::of($handler);

        if ($type->hasPublicInstanceMethod('handle')) {
            return Some::create($type);
        }

        if (! $type->hasPublicInstanceMethod('__invoke')) {
            return None::create();
        }

        return $type->method('__invoke')->returnType()
            ->filter(fn (DeclaredType $result) => $result->namesClass())
            ->flatMap(fn (DeclaredType $result) => Reflector::find($result->name()))
            ->filter(fn (Reflector $result) => $result->hasPublicInstanceMethod('handle'));
    }
}
