<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * A driver of a subagent on the user's machine: the terminal of its parent starts it without a window, once for each
 * prompt, and the waiter beside it stays between two prompts.
 */
interface RelayDriver extends Driver {}
