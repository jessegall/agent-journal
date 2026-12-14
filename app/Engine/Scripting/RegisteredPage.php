<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\Contracts\ScriptPage;
use Override;

/**
 * A page a script may open, with the group its domain gives it: Journal, the domain's name, then Pages.
 */
final readonly class RegisteredPage implements RegisteredName
{
    public function __construct(private string $group, public ScriptPage $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function group(): string
    {
        return $this->group;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->page::key();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return "{$this->group}.{$this->key()}";
    }
}
