<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that adds a type of actor a script can run for.
 */
interface ScriptRecipientProvider
{
    /**
     * The domain's types of actor.
     *
     * @return list<class-string<ScriptRecipient>>
     */
    public function scriptRecipients(): array;
}
