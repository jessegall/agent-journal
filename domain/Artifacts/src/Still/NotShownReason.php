<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * Why a screen is not shown.
 */
enum NotShownReason: string
{
    case NotUtf8 = 'not_utf8';
    case ControlCharacter = 'control_character';
    case TooDeep = 'too_deep';
    case FileTooLarge = 'file_too_large';
    case PageTooLarge = 'page_too_large';
    case TooMuchDrawn = 'too_much_drawn';
    case DrawsItself = 'draws_itself';
    case TooManyPieces = 'too_many_pieces';
    case ReadsDifferently = 'reads_differently';
}
