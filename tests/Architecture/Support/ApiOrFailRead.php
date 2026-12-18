<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\MethodCall;

/**
 * An Option read of another domain's API ended by getOrThrow with a refusal that only says the record is missing: the
 * whole call, the read, the API's class and the read's name.
 */
final readonly class ApiOrFailRead
{
    /**
     * @param  MethodCall  $call  the getOrThrow call
     * @param  MethodCall  $read  the API read it ends
     * @param  string  $apiClass  the full name of the API's class
     * @param  string  $method
     */
    public function __construct(
        public MethodCall $call,
        public MethodCall $read,
        public string $apiClass,
        public string $method,
    ) {}

    /**
     * The name of the read's OrFail sibling.
     */
    public function siblingName(): string
    {
        return $this->method.'OrFail';
    }
}
