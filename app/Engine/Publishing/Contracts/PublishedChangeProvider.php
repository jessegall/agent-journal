<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

/**
 * A domain whose records change the files the journal gives agents, such as its skills.
 */
interface PublishedChangeProvider
{
    /**
     * The events after which agents may get other files.
     *
     * @return list<class-string>
     */
    public function publishedChangeEvents(): array;
}
