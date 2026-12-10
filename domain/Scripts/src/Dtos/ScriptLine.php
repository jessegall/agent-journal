<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\ScriptRange;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ScriptLine extends Dto
{
    private function __construct(
        public readonly string $token,
        public readonly string $operand,
        public readonly ScriptRange $source,
        public readonly ScriptRange $operandSource,
    ) {}

    public static function read(string $line, int $number): self
    {
        $body = ltrim($line);
        $column = mb_strlen($line) - mb_strlen($body) + 1;
        $pieces = self::tokensOf($body, $number, $column);

        $token = $pieces[0][0];

        [$operand, $offset] = $pieces[1] ?? [
            '',
            strlen($token),
        ];

        $operandColumn = self::operandColumn($body, $offset, $column);

        return new self(
            $token,
            $operand,
            new ScriptRange($number, $column, mb_strlen($token)),
            new ScriptRange($number, $operandColumn, mb_strlen($operand)),
        );
    }

    public function isBlank(): bool
    {
        return $this->token === '' || str_starts_with($this->token, '#');
    }

    /** @return list<array{string, int}> */
    private static function tokensOf(string $body, int $number, int $column): array
    {
        $trimmed = rtrim($body);
        $pieces = preg_split('/\h+/u', $trimmed, 2, PREG_SPLIT_OFFSET_CAPTURE);

        if ($pieces === false) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::InvalidForm,
                new ScriptRange($number, $column, 1),
                'Expected UTF-8.',
            );
        }

        return $pieces;
    }

    private static function operandColumn(string $body, int $offset, int $column): int
    {
        $indent = substr($body, 0, $offset);

        return $column + mb_strlen($indent);
    }
}
