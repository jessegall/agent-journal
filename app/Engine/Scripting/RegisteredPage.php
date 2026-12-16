<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\ScriptPage;
use Override;

/**
 * A page a script may open, with the group its domain gives it: Journal, the domain's name, then Pages.
 */
final readonly class RegisteredPage extends GroupedName
{
    public function __construct(string $group, public ScriptPage $page)
    {
        parent::__construct($group);
    }

    #[Override]
    public function key(): string
    {
        return $this->page::key();
    }
}
