<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Bootstrap\Attributes\Rules;

use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * On a trait: a class that uses it implements at least one of these interfaces, or it is refused when the container
 * resolves it. Repeated, each one must hold.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class RequiresInterface
{
    /**
     * @var list<class-string>
     */
    public array $interfaces;

    /**
     * @param  class-string  ...$interfaces
     */
    public function __construct(string ...$interfaces)
    {
        $this->interfaces = array_values($interfaces);
    }

    /**
     * @param  Reflector<object>  $type
     */
    public function isMetBy(Reflector $type): bool
    {
        return array_intersect($this->interfaces, $type->typeNames()) !== [];
    }
}
