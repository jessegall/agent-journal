<?php

declare(strict_types=1);

namespace Domain\Code\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the menu of an open file's tab can do with it.
 */
#[TypeScript]
enum CodeTabChoice: string
{
    case Close = 'close';
    case CloseOthers = 'closeOthers';
    case CloseLeft = 'closeLeft';
    case CloseRight = 'closeRight';
    case CloseAll = 'closeAll';
    case CopyPath = 'copyPath';
    case ShowInFiles = 'showInFiles';
}
