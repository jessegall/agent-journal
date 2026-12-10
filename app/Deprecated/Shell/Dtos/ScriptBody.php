<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Shell\Data\ScriptBinding;
use Spatie\LaravelData\Dto;

/**
 * A package script as written: its binding and its body lines, each a shell line, an @-reference or a callback.
 *
 * @deprecated
 */
final class ScriptBody extends Dto
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(public readonly ScriptBinding $binding, public readonly array $lines) {}
}
