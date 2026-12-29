<?php

declare(strict_types=1);

namespace Domain\Skills\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * A skill as other domains get it: its name, when to read it and whether every agent has to.
 */
interface SkillContract extends ApiRecord
{
    /**
     * The name it goes by.
     */
    public string $name { get; }

    /**
     * When to read it.
     */
    public string $description { get; }

    /**
     * Whether every agent has to read it.
     */
    public bool $isRequired { get; }
}
