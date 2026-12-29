<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

/**
 * Why the words of a reply command were not sent where it names.
 */
enum TagRefusal: string
{
    case MayNotWrite = 'may_not_write';

    case NoSuchMessage = 'no_such_message';
}
