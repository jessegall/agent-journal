<?php

declare(strict_types=1);

namespace Tests\Fixtures\RepeatedInterfaces;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResourceStore;
use Countable;
use Stringable;

/** An API that names what its contract already is. */
final class LampsApi implements ResourceApi, DomainApi {}

interface BulbsApi extends DomainApi, ResourceApi, ResourceStore {}

enum LampColor implements DomainApi, ResourceApi {}

final class LampList implements Countable, Stringable {}
