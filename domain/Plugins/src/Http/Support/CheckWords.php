<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use Illuminate\Contracts\Translation\Translator;

/**
 * Puts a rule or a reason a checker gives in the journal's words; one the language file does not know stays the plain
 * text it is.
 */
final readonly class CheckWords
{
    /**
     * The shape of a rule or reason that may name a text of the language file.
     */
    private const string CODE_PATTERN = '/^[a-z0-9_-]{1,64}$/';

    public function __construct(private Translator $translator) {}

    /**
     * The name of the rule.
     */
    public function rule(string $code): string
    {
        return $this->wordsOf('rules', $code);
    }

    /**
     * Why something was not checked.
     */
    public function reason(string $code): string
    {
        return $this->wordsOf('reasons', $code);
    }

    /**
     * The words of the code in the group, or the code itself.
     */
    private function wordsOf(string $group, string $code): string
    {
        $key = "plugins.{$group}.{$code}";

        if ($this->isKnown($code, $key)) {
            return (string) $this->translator->get($key);
        }

        return $code;
    }

    /**
     * Whether it is known.
     */
    private function isKnown(string $code, string $key): bool
    {
        return preg_match(self::CODE_PATTERN, $code) === 1 && $this->translator->has($key);
    }
}
