<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How lines of text stand on a terminal screen.
 */
enum MenuTextLook: string
{
    use ComparesSelf;

    /**
     * Every line in the text colour, in the text column.
     */
    case Plain = 'plain';

    /**
     * The first line in the text colour and the rest muted, in the text column.
     */
    case Lead = 'lead';

    /**
     * Centred under a first screen's title: the first line in the text colour, the rest muted.
     */
    case Greeting = 'greeting';

    /**
     * In bold, such as an address to open.
     */
    case Strong = 'strong';

    /**
     * Muted, a note beside the rest.
     */
    case Note = 'note';

    /**
     * Muted inside a rounded frame, the first line after the sign of information: a note to act on.
     */
    case Boxed = 'boxed';
}
