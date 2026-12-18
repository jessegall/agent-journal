<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongCalls;

final class NamedCall
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(public string $title, public string $address, public array $lines, public int $count) {}

    public static function ofAddress(string $address): self
    {
        return new self(
            title: 'the title of the report',
            address: $address,
            lines: [
                'one',
                'two',
            ],
            count: 2,
        );
    }

    public static function ofTitle(string $title): self
    {
        return new self(
            title: $title,
            address: 'the address the report is sent to first',
            lines: array_filter([$title]),
            count: count([
                $title,
            ]),
        );
    }
}
