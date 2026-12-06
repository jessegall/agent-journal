<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Attribute;

/**
 * Names the id a resolver parameter reads its record by: a property of the command, such as sessionId, or a dotted
 * path to another value of the entry, such as a column of an earlier resolver property, restart.session_id.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Bind
{
    private const string COMMAND = 'command';

    public function __construct(public string $path) {}

    public function scope(): IdScope
    {
        $path = str_contains($this->path, '.') ? $this->path : self::COMMAND.'.'.$this->path;

        return new IdScope(new EntryValue($path));
    }
}
