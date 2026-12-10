<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

/**
 * A domain that offers guided creation: for each noun it creates, the producer that asks its questions and drafts it.
 *
 * @deprecated
 */
interface DraftBuilderProvider
{
    /**
     * @return array<string, class-string<DraftBuilder>>
     */
    public function draftBuilders(): array;
}
