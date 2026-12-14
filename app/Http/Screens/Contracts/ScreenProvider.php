<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

/**
 * Lists the screens of a domain or of the journal itself: its pages, and the child screens it adds to a page of its own or
 * of another domain. A page opens at the address it declares, and a child screen beside the page it extends.
 */
interface ScreenProvider
{
    /**
     * The screens; of two whose addresses both fit, the first listed opens.
     *
     * @return list<class-string>
     */
    public function screens(): array;
}
