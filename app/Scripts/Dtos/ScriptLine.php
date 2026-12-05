<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use App\Profiles\Enums\DiagnosticCode;
use App\Scripts\Data\ScriptRange;
use App\Scripts\Exceptions\ScriptSyntaxError;
use Spatie\LaravelData\Dto;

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
        $pieces = preg_split('/\h+/u', rtrim($body), 2, PREG_SPLIT_OFFSET_CAPTURE);

        if ($pieces === false) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::InvalidForm,
                new ScriptRange($number, $column, 1),
                'Expected UTF-8.',
            );
        }

        $token = $pieces[0][0];

        [$operand, $offset] = $pieces[1] ?? [
            '',
            strlen($token),
        ];

        return new self(
            $token,
            $operand,
            new ScriptRange($number, $column, mb_strlen($token)),
            new ScriptRange($number, $column + mb_strlen(substr($body, 0, $offset)), mb_strlen($operand)),
        );
    }

    public function isBlank(): bool
    {
        return $this->token === '' || str_starts_with($this->token, '#');
    }
}
