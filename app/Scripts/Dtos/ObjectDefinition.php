<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Domain\Scripts\Dtos\ObjectMember;
use Spatie\LaravelData\Dto;

final class ObjectDefinition extends Dto
{
    /**
     * @param  class-string  $class
     * @param  array<string, ObjectMember>  $members
     */
    public function __construct(
        public readonly string $key,
        public readonly string $class,
        public readonly string $owner,
        public readonly string $contextParameter,
        public readonly array $members,
    ) {}
}
