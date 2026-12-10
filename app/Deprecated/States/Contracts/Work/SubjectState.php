<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\States\References\SubjectReference;

/**
 * A state about one subject run, such as the task run it works on; with its type the subject is the state's identity
 * on a stack. A state without it is about no subject.
 *
 * @deprecated
 */
interface SubjectState
{
    /**
     * The subject run the state is about, answered from its own values.
     */
    public function subject(): SubjectReference;
}
