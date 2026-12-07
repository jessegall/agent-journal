<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Spatie\LaravelData\Dto;
use App\Profiles\Dtos\OperationKey;

final class ObjectMember extends Dto
{
    /**
     * @param  string  $name  the word a script names the member by
     * @param  string  $property  the object's property that holds its value
     */
    public function __construct(
        public readonly string $name,
        public readonly string $property,
        public readonly OperationKey $read,
    ) {}
}
