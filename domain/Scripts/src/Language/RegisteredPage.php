<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptPage;
use Override;

/**
 * A page a script may open, with its group: Journal, the domain's name, then Pages.
 */
final readonly class RegisteredPage extends GroupedName
{
    public function __construct(public ScriptPage $page)
    {
        parent::__construct(WordOf::of($page));
    }

    #[Override]
    protected function section(): string
    {
        return 'Pages';
    }
}
