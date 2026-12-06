<?php

declare(strict_types=1);

namespace Tests\Fixtures\Search;

use App\Access\Contracts\ReadGrant;
use App\Access\Exceptions\ReadGrantRefused;
use App\Shell\Dtos\AllowedNameList;
use App\Support\Reads\Data\ReadRequest;

/**
 * An agent's grant that allows exactly the reads it is given by name.
 */
final readonly class NamedReadGrant implements ReadGrant
{
    /**
     * @param  list<string>  $allowedReads
     */
    public function __construct(private array $allowedReads) {}

    public function allows(ReadRequest $request): bool
    {
        return in_array($request->name, $this->allowedReads, true);
    }

    public function assertAllowed(ReadRequest $request): void
    {
        if (! $this->allows($request)) {
            throw ReadGrantRefused::because("{$request->name} is not granted");
        }
    }

    public function allowedTargets(string $name): AllowedNameList
    {
        return in_array($name, $this->allowedReads, true) ? AllowedNameList::all() : AllowedNameList::only([]);
    }
}
