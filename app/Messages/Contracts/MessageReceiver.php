<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

/**
 * Something messages are sent to; a message to it is stored in its inbox.
 */
interface MessageReceiver extends MessageParticipant {}
