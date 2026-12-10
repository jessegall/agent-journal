<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpToken;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every single-quoted or plain double-quoted string a PHP file writes, with its line; comments are no strings.
 *
 * @extends ArchitectureValidator<array{line: int, text: string}>
 */
final readonly class StringLiteralScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'string-literals-1';
    }

    public function collect(ParsedFile $file): array
    {
        $strings = array_filter(PhpToken::tokenize($file->code), self::isStringLiteral(...));

        return array_values(array_map(self::literalOf(...), $strings));
    }

    private static function isStringLiteral(PhpToken $token): bool
    {
        return $token->is(T_CONSTANT_ENCAPSED_STRING);
    }

    /**
     * @return array{line: int, text: string}
     */
    private static function literalOf(PhpToken $token): array
    {
        return ['line' => $token->line, 'text' => $token->text];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('browser labels and server page texts are read', ['tests/Fixtures/MachineTexts'], [['line' => 3, 'text' => '\'Open on another computer\'']])];
    }
}
