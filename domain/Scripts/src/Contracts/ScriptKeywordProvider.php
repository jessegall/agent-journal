<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * @deprecated
 */
interface ScriptKeywordProvider
{
    /**
     * @return list<ScriptKeywordDefinition>
     */
    public function scriptKeywords(): array;
}
