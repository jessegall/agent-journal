<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A redirect operator of the shell, by the characters it is written with, longest first.
 */
enum RedirectType: string
{
    use ComparesSelf;
    case AppendOutputAndError = '&>>';
    case HereString = '<<<';
    case HereDocumentStrippingTabs = '<<-';
    case OutputAndError = '&>';
    case Append = '>>';
    case Clobber = '>|';
    case DuplicateInput = '<&';
    case DuplicateOutput = '>&';
    case ReadWrite = '<>';
    case HereDocument = '<<';
    case Input = '<';
    case Output = '>';
}
