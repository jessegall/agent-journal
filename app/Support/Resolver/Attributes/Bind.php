<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\IdScope;
use Attribute;

/**
 * Names a value of what is handed to the running method, the command of a handler or the event of a state's method,
 * by its path: restartId, or request.sessionId for a value inside one. On a resolver parameter it binds the parameter
 * to the id it reads its record by, the parameter's own name with Id when it names nothing; in a scope it is the
 * value the scope takes.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Bind implements ScopeSource
{
    private const string ID_SUFFIX = 'Id';

    /**
     * @param  string  $entry  the entry value the path starts in when it is not what the method is handed
     */
    public function __construct(public string $path = '', public string $entry = '') {}

    /**
     * A value of another entry value than the one handed to the method, such as who is signed in.
     */
    public static function inEntry(string $entry, string $path): self
    {
        return new self($path, $entry);
    }

    /**
     * This bind, naming the given path when it names none.
     */
    public function orNamed(string $path): self
    {
        return $this->path === '' ? new self($path, $this->entry) : $this;
    }

    /**
     * The scope on the bound id, for the parameter of this name.
     */
    public function scopeFor(string $parameter): IdScope
    {
        return new IdScope($this->orNamed($parameter.self::ID_SUFFIX));
    }
}
