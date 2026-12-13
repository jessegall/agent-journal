<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Scripts\Language\ScriptSyntaxError;

/**
 * A script refused, with the refusal code a caller answers by.
 */
final class ScriptRefused extends DomainRefusal
{
    /**
     * The refusal for a source that does not read as a script.
     */
    public static function syntax(ScriptSyntaxError $error): self
    {
        return new self('script.syntax', $error->getMessage(), 'source');
    }
}
