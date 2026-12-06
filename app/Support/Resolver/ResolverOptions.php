<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Resolver\Contracts\Resolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What an injected resolver's makers do with the records they pick out: read them under a lock, in its mode, or not.
 */
final readonly class ResolverOptions
{
    /**
     * @param  Option<ReadLock>  $lock
     */
    public function __construct(public Option $lock) {}

    public static function unlocked(): self
    {
        return new self(None::create());
    }

    public static function lockedAs(ReadLock $mode): self
    {
        return new self(Some::create($mode));
    }
}
