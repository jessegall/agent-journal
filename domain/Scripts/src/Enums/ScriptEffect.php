<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use Domain\Scripts\Dtos\OperationKey;

/**
 * @deprecated
 */
enum ScriptEffect: string
{
    case RunEvidence = 'script.run-evidence';

    public function operation(): OperationKey
    {
        return new OperationKey($this->value);
    }
}
