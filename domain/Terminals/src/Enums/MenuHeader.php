<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

/**
 * The headers a terminal and the journal send each other about a menu, each beginning with the name of the menu.
 */
enum MenuHeader: string
{
    /**
     * The answer: the name, and `wait`, `person`, `escape` or the number of the line to take.
     */
    case Choice = 'Journal-Menu-Choice';

    /**
     * The name of the menu the terminal waits for an answer to.
     */
    case Waits = 'Journal-Menu-Waits';

    /**
     * The name, and `gone` or `stays` for the menu after the keys were pressed.
     */
    case Result = 'Journal-Menu-Result';
}
