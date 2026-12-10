<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

/**
 * A command a state's hook reply depends on: when the state yields it, it runs at once inside the hook, before the
 * state replies, rather than after the hook commits.
 *
 * @deprecated
 */
interface HookReplyCommand {}
