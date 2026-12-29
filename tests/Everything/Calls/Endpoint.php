<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Data\JournalDto;

/**
 * An address of the journal with one of its methods, as the routes name it.
 */
final class Endpoint extends JournalDto
{
    public function __construct(public readonly string $method, public readonly string $address) {}

    /**
     * The endpoint a name such as "GET tasks/{task}" stands for.
     */
    public static function named(string $name): self
    {
        [$method, $address] = explode(' ', $name, 2);

        return new self($method, $address);
    }

    /**
     * The method and the address, by which a run names the endpoint.
     */
    public function name(): string
    {
        return "{$this->method} {$this->address}";
    }
}
