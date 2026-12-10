<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Contracts\ScriptKeywordDefinition;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class RegisteredKeyword extends Dto
{
    public function __construct(public readonly ScriptKeywordDefinition $definition, public readonly string $owner) {}
}
