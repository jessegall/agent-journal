<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptCheck;

interface ScriptChecker
{
    /**
     * What is wrong with the script source, if anything, before it is saved.
     */
    public function check(ScriptSource $source): ScriptCheck;
}
