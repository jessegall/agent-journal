<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MethodBodyCalls;

/**
 * A shelf with a method that saves and announces a change, which two methods write out again; a run with another
 * value and a lone statement are left.
 */
final class Shelf
{
    private int $width = 0;

    private string $label = '';

    /**
     * @var list<string>
     */
    private array $log = [];

    public function widen(int $by): void
    {
        $this->width += $by;
        $this->store();
        $this->announce('widened');
    }

    public function rename(string $label): void
    {
        $this->label = $label;

        if ($label !== '') {
            $this->store();
            $this->announce('renamed');
        }
    }

    public function clear(): void
    {
        $this->store();
        $this->log[] = 'cleared';
    }

    public function shrink(): void
    {
        $this->width--;
        $this->saveChange('widened');
    }

    private function saveChange(string $what): void
    {
        $this->store();
        $this->announce($what);
    }

    private function store(): void
    {
        $this->log[] = 'stored';
    }

    private function announce(string $what): void
    {
        $this->log[] = $what;
    }
}
