<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Problems\Exceptions\ProblemRefused;
use App\Problems\ProblemHelp;
use App\Problems\Values\ProblemRecipient;

/**
 * Who the owner chose to help with a problem: an existing agent, or a new agent to start.
 */
interface ProblemHelpChoice
{
    /**
     * The recipient the choice names, made through the help it is given to.
     *
     * @throws ProblemRefused
     */
    public function recipientIn(ProblemHelp $help): ProblemRecipient;
}
