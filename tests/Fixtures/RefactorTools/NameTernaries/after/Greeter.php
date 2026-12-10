<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameTernaries;

/**
 * A class whose ternaries the tool names.
 */
final class Greeter
{
    public function greet(string $name, bool $isLoud): string
    {
        $text = $this->text($isLoud, $name);

        return $text;
    }

    public function farewell(string $name, bool $isLoud): string
    {
        $text = $isLoud ? 'BYE' : $name;

        return $text;
    }

    public function fallback(string $name): string
    {
        $label = $name ?: 'none';

        return $label;
    }

    public function direct(string $name, bool $isLoud): string
    {
        return $isLoud ? 'HI' : $name;
    }
    private function text(bool $isLoud, string $name): string
    {
        if ($isLoud) {
            return 'HELLO';
        }
        return $name;
    }
}
