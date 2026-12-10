<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Http\Pages\PageObject;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * What every controller of the journal stands on: a page is rendered by naming its page object and the values it is
 * made from.
 *
 * @deprecated
 */
abstract readonly class JournalController
{
    /**
     * Inertia's response factory, which every page is rendered through.
     */
    public function __construct(private ResponseFactory $inertia) {}

    /**
     * Renders the page object made from the payload, through Inertia.
     *
     * @param  class-string<PageObject>  $page
     */
    protected function renderPage(string $page, mixed ...$payload): Response
    {
        $object = $page::from($payload);

        return $this->inertia->render($object->component(), $object);
    }
}
