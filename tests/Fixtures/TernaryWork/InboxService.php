<?php

declare(strict_types=1);

namespace Tests\Fixtures\TernaryWork;

/**
 * Ternaries that do work in one branch, beside the plain ones and the named method the ternary check lets through.
 */
final class InboxService
{
    public int $size = 0;

    public function targetInline(int|null $number): string|null
    {
        $target = $number === null
            ? null
            : $this->messageAt($number, 'inbox');

        return $target;
    }

    public function labelInline(bool $isShown, string $title): string
    {
        return $isShown ? str_pad($title, 10) : '';
    }

    public function sizePlain(InboxService|null $service): int
    {
        return $service === null ? 0 : $service->size;
    }

    public function messageEitherInline(bool $isInbox, int $number): string
    {
        return $isInbox ? $this->messageAt($number, 'inbox') : $this->messageAt($number, 'outbox');
    }

    public function statePlain(bool $isOpen): string
    {
        return $isOpen ? 'open' : 'closed';
    }

    public function targetNamed(int|null $number): string|null
    {
        return $this->target($number);
    }

    private function target(int|null $number): string|null
    {
        if ($number === null) {
            return null;
        }

        return $this->messageAt($number, 'inbox');
    }

    private function messageAt(int $number, string $inbox): string
    {
        return "{$inbox}:{$number}";
    }
}
