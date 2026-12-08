<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Resolver\Contracts\Scope;
use Closure;

/**
 * A resolver's scope constant as a #[Scoped] gives it, such as InboxResolver::ATTACHED_TO, with the targets of its
 * values that follow it.
 */
final readonly class GeneratedScope
{
    /**
     * @param  Closure(PropertyTarget<object>): Scope  $build
     * @param  list<mixed>  $targets
     */
    public function __construct(public Closure $build, public array $targets = []) {}

    /**
     * The scope built for the class the handler is handed.
     *
     * @param  class-string|''  $input
     */
    public function scopeFor(string $input): Scope
    {
        return ($this->build)(new PropertyTarget($input, $this->targets));
    }
}
