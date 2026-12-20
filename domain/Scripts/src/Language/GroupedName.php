<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Attributes\EnumWord;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\RegisteredName;
use Illuminate\Support\Str;
use Override;

/**
 * A name a script uses, made of the domain it is about, its section and its key.
 */
abstract readonly class GroupedName implements RegisteredName
{
    public function __construct(private WordOf|EnumWord $word) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function group(): string
    {
        $domain = Str::beforeLast(class_basename($this->word->domain), 'Domain');

        return "Journal.{$domain}.{$this->section()}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function key(): string
    {
        return $this->word->key;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function name(): string
    {
        return "{$this->group()}.{$this->key()}";
    }

    /**
     * The part of the name between the domain and the key, such as Scope.
     */
    abstract protected function section(): string;
}
