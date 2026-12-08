<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\IdListScope;
use App\Support\Resolver\Scopes\IdScope;
use Attribute;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Support\Str;

/**
 * Names a value of what the running method is handed, a command or an event, by its path, such as restartId. On a
 * resolver parameter it is the id the record is read by, the parameter's name with Id when it names nothing; in a
 * scope it is the value the scope takes.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Bind implements ContextualAttribute, ScopeSource
{
    private const string ID_SUFFIX = 'Id';

    private const string ID_LIST_SUFFIX = 'Ids';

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
        if (! $this->hasPath()) {
            return new self($path, $this->entry);
        }

        return $this;
    }

    /**
     * The scope on the bound id, for the parameter of this name.
     */
    public function scopeFor(string $parameter): IdScope
    {
        return new IdScope($this->orNamed(self::idNameOf($parameter)));
    }

    /**
     * The scope on the bound list of ids, for the collection parameter of this name: $inboxes by inboxIds.
     */
    public function listScopeFor(string $parameter): IdListScope
    {
        $listName = Str::singular($parameter).self::ID_LIST_SUFFIX;

        return new IdListScope($this->orNamed($listName));
    }

    /**
     * The name of the id a parameter is bound by: $session by sessionId.
     */
    private static function idNameOf(string $parameter): string
    {
        return $parameter.self::ID_SUFFIX;
    }

    /** @phpstan-assert-if-true !'' $this->path */
    private function hasPath(): bool
    {
        return $this->path !== '';
    }
}
