<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

/**
 * A chat handler that works only in a chat that is not being removed: the chat it reads is limited to such a one.
 *
 * @deprecated
 */
interface ActiveChatHandler {}
