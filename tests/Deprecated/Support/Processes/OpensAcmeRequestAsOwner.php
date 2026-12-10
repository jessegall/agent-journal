<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
/**
 * An open acme verify request and the owner who reviews it on the web pages, without the Vite build.
 */
trait OpensAcmeRequestAsOwner
{
    use RunsAcmeRequests;

    protected function setUpOpensAcmeRequestAsOwner(): void
    {
        $this->withoutVite();
        $this->journal->owner();
        $this->openAcmeRequest();
    }
}
