<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainApiContracts;

use App\Engine\Domains\Contracts\DomainApi;
use Illuminate\Container\Attributes\Bind;

#[Bind(HallsApi::class)]
interface Halls extends DomainApi {}
