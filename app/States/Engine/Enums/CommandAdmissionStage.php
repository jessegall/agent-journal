<?php

declare(strict_types=1);

namespace App\States\Engine\Enums;

/**
 * @deprecated
 */
enum CommandAdmissionStage: string
{
    case BeforeMiddleware = 'before_middleware';
    case BeforeHandler = 'before_handler';
}
