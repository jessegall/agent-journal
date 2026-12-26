<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * A driver of a native agent, which the provider's own program starts inside another driver, such as with Claude's
 * Agent tool. The journal only sees it: it never starts one, sends it a prompt or stops it.
 */
interface NativeDriver extends Driver {}
