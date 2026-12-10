<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptValidation;

/**
 * @deprecated
 */
interface ScriptValidator
{
    /**
     * What is wrong with the script source, if anything, before it is saved.
     */
    public function validate(ScriptSource $source): ScriptValidation;
}
