<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use Illuminate\Contracts\Translation\Translator;

/**
 * Puts a reason a checker gives in the journal's words; one the language file does not know stays the plain text it is.
 */
final readonly class CheckReasonTranslator
{
    /**
     * The shape of a reason that may name a text of the language file.
     */
    private const string CODE_PATTERN = '/^[a-z0-9_-]{1,64}$/';

    public function __construct(private Translator $translator) {}

    /**
     * Why something was not checked.
     */
    public function reason(string $code): string
    {
        $key = "plugins.reasons.{$code}";

        if ($this->isKnown($code, $key)) {
            return (string) $this->translator->get($key);
        }

        return $code;
    }

    /**
     * Whether there is a text for the reason of a check.
     */
    private function isKnown(string $code, string $key): bool
    {
        return preg_match(self::CODE_PATTERN, $code) === 1 && $this->translator->has($key);
    }
}
