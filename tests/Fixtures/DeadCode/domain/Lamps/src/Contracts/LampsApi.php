<?php

declare(strict_types=1);

namespace Domain\Lamps\Contracts;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The Api of the lamps: another domain reads their colour and the example extension dims one. Only their own domain and a
 * test make one, and only another fixture repairs one.
 */
interface LampsApi extends DomainApi
{
    public function colourOf(string $id): string;

    public function create(string $colour): string;

    public function dim(string $id): void;

    public function repair(string $id): void;
}
