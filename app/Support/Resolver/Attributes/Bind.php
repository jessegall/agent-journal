<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Attribute;

/**
 * Names the id a resolver parameter reads its record by: a value of the command, such as sessionId or
 * request.sessionId.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Bind
{
    private const string COMMAND = 'command';

    public function __construct(public string $path) {}

    public function scope(): IdScope
    {
        return new IdScope(new EntryValue(self::COMMAND.'.'.$this->path));
    }
}
