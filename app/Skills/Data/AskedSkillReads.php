<?php

declare(strict_types=1);

namespace App\Skills\Data;

use Spatie\LaravelData\Dto;

/**
 * What asking a session to read skills answers: the keys it is now asked to read.
 */
final class AskedSkillReads extends Dto
{
    /**
     * @param  list<string>  $skillKeys
     */
    public function __construct(public readonly array $skillKeys) {}
}
