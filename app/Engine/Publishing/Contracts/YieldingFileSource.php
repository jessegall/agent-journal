<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

/**
 * A source whose files give way: one is left out where another source claims its destination, also when they differ
 * only in capitals, so it never replaces a project's or a user's own file.
 */
interface YieldingFileSource extends AgentFileSource {}
