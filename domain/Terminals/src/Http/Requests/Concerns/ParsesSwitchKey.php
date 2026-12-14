<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests\Concerns;

/**
 * Reads the key a terminal switches between its program and the settings with, which the launcher names with each
 * screen it asks for.
 */
trait ParsesSwitchKey
{
    /**
     * The switch key the request names: a function key from F1 to F12, or off when none switches; F12 when it names none.
     */
    public function switchKey(): string
    {
        $named = (string) $this->header('Journal-Switch-Key');
        $isKnown = preg_match('/^(F([1-9]|1[0-2])|off)$/', $named) === 1;

        if ($isKnown) {
            return $named;
        }

        return 'F12';
    }
}
