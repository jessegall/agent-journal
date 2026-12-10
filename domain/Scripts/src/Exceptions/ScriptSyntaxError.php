<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use Domain\Scripts\Data\ScriptDiagnostic;
use Domain\Scripts\Data\ScriptRange;
use Domain\Scripts\Enums\DiagnosticCode;
use RuntimeException;
use Throwable;

/**
 * @deprecated
 */
final class ScriptSyntaxError extends RuntimeException
{
    private function __construct(public readonly ScriptDiagnostic $diagnostic, Throwable|null $cause = null)
    {
        parent::__construct($diagnostic->message, 0, $cause);
    }

    public static function at(
        DiagnosticCode $code,
        ScriptRange $range,
        string $message,
        string $expected = '',
        Throwable|null $cause = null,
    ): self {
        $diagnostic = ScriptDiagnostic::from([
            'code' => $code->value,
            'message' => $message,
            'line' => $range->line,
            'column' => $range->column,
            'length' => $range->length,
            'expectedForm' => $expected,
        ]);

        return new self($diagnostic, $cause);
    }
}
