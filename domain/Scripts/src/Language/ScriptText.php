<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;

/**
 * The text a SEND or DENY gives: its value, with the value of each {name} put in where a written text names it.
 */
final readonly class ScriptText
{
    /**
     * A name between braces, such as {hook.command}.
     */
    private const string PLACEHOLDER = '/\\{([A-Za-z_][\\w.]*)\\}/';

    public function __construct(private OperandNode $value) {}

    /**
     * The text for this run, every {name} filled in.
     */
    public function in(ScriptRun $run): string
    {
        $text = (string) $this->value->valueIn($run);

        if (! $this->value instanceof LiteralNode) {
            return $text;
        }

        return (string) preg_replace_callback(
            self::PLACEHOLDER,
            static fn (array $match): string => self::valueText($run->valueAt(explode('.', $match[1]))),
            $text,
        );
    }

    /**
     * Hands the validation the value and every name the text puts in.
     */
    public function validate(ScriptValidation $validation, int $line): void
    {
        $this->value->validateWith($validation);

        if (! $this->value instanceof LiteralNode) {
            return;
        }

        preg_match_all(self::PLACEHOLDER, (string) $this->value->value, $matches);

        foreach ($matches[1] as $name) {
            $path = explode('.', $name);

            $validation->field($path, $line);
        }
    }

    /**
     * A value as it stands in a text: a list joined by commas, yes or no as true or false.
     */
    private static function valueText(mixed $value): string
    {
        return match (true) {
            is_array($value) => implode(', ', array_map(self::valueText(...), $value)),
            is_bool($value) => $value ? 'true' : 'false',
            default => (string) $value,
        };
    }
}
