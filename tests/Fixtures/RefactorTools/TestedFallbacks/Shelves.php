<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TestedFallbacks;

use PhpOption\Option;
use RuntimeException;

final class Shelves
{
    public function optionThrow(Option $label): string
    {
        $text = $label->getOrElse('');

        if ($text === '') {
            throw new RuntimeException('No label');
        }

        return $text;
    }

    public function coalesceThrow(?string $label): string
    {
        $text = $label ?? '';

        if ('' === $text) {
            throw new RuntimeException('No label');
        }

        return $text;
    }

    public function optionReturn(Option $label): string
    {
        $text = $label->getOrElse('');

        if ($text === '') {
            return 'none';
        }

        return $text;
    }

    public function usedBetween(Option $label): string
    {
        $text = $label->getOrElse('');
        $this->keep($text);

        if ($text === '') {
            throw new RuntimeException('No label');
        }

        return $text;
    }

    public function doesMore(Option $label): string
    {
        $text = $label->getOrElse('');

        if ($text === '') {
            $this->keep($text);

            throw new RuntimeException('No label');
        }

        return $text;
    }

    private function keep(string $text): void {}
}
