<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * @deprecated
 */
interface ScriptObjectProvider
{
    /**
     * @return list<class-string>
     */
    public function scriptObjects(): array;
}
