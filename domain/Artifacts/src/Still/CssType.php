<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The pieces CSS is read in, as the standard names them.
 */
enum CssType
{
    use ComparesSelf;

    case Whitespace;
    case Comment;
    case Ident;
    case Function;
    case AtKeyword;
    case Hash;
    case Text;
    case BadText;
    case Url;
    case BadUrl;
    case Number;
    case Delim;
    case Colon;
    case Semicolon;
    case Comma;
    case Outside;
    case Paren;
    case Square;
    case Curly;
    case Close;
}
