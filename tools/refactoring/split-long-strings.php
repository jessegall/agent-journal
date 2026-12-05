<?php

declare(strict_types=1);

/*
 * Splits a plain string literal that makes its line wider than 120 characters into concatenated parts at spaces, each
 * continuation on its own line one indent deeper, so every line fits. Strings with interpolation are left for a user.
 *
 * Usage: php tools/refactoring/split-long-strings.php <folder or file>...
 */

const LIMIT = 120;

require_once __DIR__.'/php-files.php';

/**
 * The literal split into quoted parts joined by a dot, each continuation on a new line at the given indent, so that no
 * part starts past the first part's column and every line stays within the limit.
 */
function splitLiteral(string $literal, int $firstColumn, string $indent): string
{
    $quote = $literal[0];
    $body = substr($literal, 1, -1);
    $pieces = [];
    $capacity = LIMIT - $firstColumn - 3;

    while (strlen($body) > $capacity) {
        $cut = strrpos(substr($body, 0, $capacity), ' ');

        if ($cut === false || $cut === 0) {
            break;
        }

        $piece = substr($body, 0, $cut + 1);

        if (str_ends_with($piece, '\\')) {
            break;
        }

        $pieces[] = $quote.$piece.$quote;
        $body = substr($body, $cut + 1);
        $capacity = LIMIT - strlen($indent) - 5;
    }

    $pieces[] = $quote.$body.$quote;

    return implode("\n".$indent.'.', $pieces);
}

$changedFiles = 0;
$splitStrings = 0;

foreach (phpFiles(array_slice($argv, 1)) as $file) {
    $source = (string) file_get_contents($file);
    $tokens = PhpToken::tokenize($source);
    $lines = explode("\n", $source);
    $rewritten = '';
    $column = 0;
    $touched = false;

    $insideDoubleQuotes = false;

    foreach ($tokens as $token) {
        $text = $token->text;
        $line = $lines[$token->line - 1] ?? '';

        if ($token->id === ord('"')) {
            $insideDoubleQuotes = ! $insideDoubleQuotes;
        }

        if ($insideDoubleQuotes && $token->id === T_ENCAPSED_AND_WHITESPACE && strlen($line) > LIMIT
            && ! str_contains($text, "\n") && $column + strlen($text) + 3 > LIMIT) {
            preg_match('/^\s*/', $line, $indent);
            $cut = strrpos(substr($text, 0, max(1, LIMIT - $column - 3)), ' ');

            if ($cut !== false && $cut > 0 && ! str_ends_with(substr($text, 0, $cut + 1), '\\')) {
                $text = substr($text, 0, $cut + 1).'"'."\n".$indent[0].'    ."'.substr($text, $cut + 1);
                $touched = true;
                $splitStrings++;
            }
        }

        if ($token->id === T_CONSTANT_ENCAPSED_STRING && strlen($line) > LIMIT && strlen($text) > 40
            && ! str_contains($text, "\n") && $column + strlen($text) + 3 > LIMIT) {
            preg_match('/^\s*/', $line, $indent);
            $split = splitLiteral($text, $column, $indent[0].'    ');

            if ($split !== $text) {
                $text = $split;
                $touched = true;
                $splitStrings++;
            }
        }

        $rewritten .= $text;
        $lastNewline = strrpos($text, "\n");
        $column = $lastNewline === false ? $column + strlen($text) : strlen($text) - $lastNewline - 1;
    }

    if ($touched) {
        file_put_contents($file, $rewritten);
        $changedFiles++;
    }
}

printf("Split %d strings in %d files.\n", $splitStrings, $changedFiles);
