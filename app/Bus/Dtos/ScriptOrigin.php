<?php

declare(strict_types=1);

namespace App\Bus\Dtos;

use App\Access\Contracts\Events\FactOrigin;
use App\Shell\Data\ScriptBinding;
use Spatie\LaravelData\Dto;

/**
 * A fact that comes from a line of a package script: the script binding beside the origin of the fact inside it.
 *
 * @deprecated
 */
final class ScriptOrigin extends Dto implements FactOrigin
{
    public function __construct(public readonly ScriptBinding $script, public readonly FactOrigin $inner) {}

    public function reference(): string
    {
        return "{$this->script->reference()} via {$this->inner->reference()}";
    }
}
