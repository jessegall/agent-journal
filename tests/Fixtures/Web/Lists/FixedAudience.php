<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Lists;

use App\Messages\Contracts\AdmittedAudience;

/** The users a test admits to every page fact. */
final readonly class FixedAudience implements AdmittedAudience
{
    /**
     * @param  list<string>  $userIds
     */
    public function __construct(private array $userIds) {}

    public function userIds(): array
    {
        return $this->userIds;
    }
}
