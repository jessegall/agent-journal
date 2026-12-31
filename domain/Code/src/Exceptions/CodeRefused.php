<?php

declare(strict_types=1);

namespace Domain\Code\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when something about the code of a project is refused.
 */
final class CodeRefused extends DomainRefusal
{
    /**
     * The refusal to send lines to a chat that is shared with another journal.
     */
    public static function sharedChat(): self
    {
        return new self('code.shared_chat', __('code.refused.shared_chat'), 'inbox');
    }
}
