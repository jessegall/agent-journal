<?php

declare(strict_types=1);

namespace App\Engine\Help;

/**
 * A part of a help page that holds the words searched for.
 */
final readonly class HelpFind
{
    /**
     * @param  HelpPage  $page
     * @param  HelpSection  $section
     * @param  bool  $isNamed  whether the words stand in its heading, or in the title of the page for the text above that
     */
    public function __construct(public HelpPage $page, public HelpSection $section, public bool $isNamed) {}
}
