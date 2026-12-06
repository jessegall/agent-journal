<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Attribute;

/**
 * Binds a resolver parameter to the id it reads its record by, a value of what is handed to the method: the command
 * of a handler, the event of a state's method. It names that value, such as restartId or request.sessionId; with
 * nothing named it is the parameter's own name with Id, sessionId for $session.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Bind
{
    private const string ID_SUFFIX = 'Id';

    public function __construct(public string $path = '') {}

    /**
     * The scope on the bound id, for the parameter of this name and the entry value handed to its method.
     */
    public function scopeFor(string $parameter, string $subject): IdScope
    {
        $path = $this->path === '' ? $parameter.self::ID_SUFFIX : $this->path;

        return new IdScope(new EntryValue($subject.'.'.$path));
    }
}
