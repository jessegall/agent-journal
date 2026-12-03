<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Access\Contracts\VisibilityCheck;

/**
 * A read an owner offers beside its pages, keyed within the owner and answered by an invokable reader that takes one
 * input Data and returns one answer Data; the browser calls it by a partial reload of the page it is on.
 */
final readonly class Loader
{
    /**
     * @param  class-string  $reader
     * @param  class-string<VisibilityCheck>|null  $visibility  null when everyone signed in may call it
     */
    private function __construct(
        public string $name,
        public string $reader,
        public string|null $visibility = null,
        public string|null $pageRoute = null,
    ) {}

    /**
     * @param  class-string  $reader
     */
    public static function make(string $name, string $reader): self
    {
        return new self($name, $reader);
    }

    /**
     * @param  class-string<VisibilityCheck>  $check
     */
    public function visibleWhen(string $check): self
    {
        return clone ($this, ['visibility' => $check]);
    }

    public function onPage(string $route): self
    {
        return clone ($this, ['pageRoute' => $route]);
    }
}
