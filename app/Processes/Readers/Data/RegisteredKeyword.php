<?php

declare(strict_types=1);

namespace App\Processes\Readers\Data;

use App\Scripts\Contracts\ScriptKeywordDefinition;
use Spatie\LaravelData\Dto;

final class RegisteredKeyword extends Dto
{
    public function __construct(public readonly ScriptKeywordDefinition $definition, public readonly string $owner) {}
}
