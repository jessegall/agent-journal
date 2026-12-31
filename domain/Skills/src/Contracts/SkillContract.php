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

    /**
     * The rows of when it is read, as they are saved.
     *
     * @var list<array<string, mixed>>
     */
    public array $triggers { get; }

    /**
     * Which version of those rows this is.
     */
    public int $triggerVersion { get; }
}
