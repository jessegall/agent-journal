<?php

declare(strict_types=1);

namespace Tests\Fixtures\NamesOutsideSitesValidator;

use App\Actors\ActorStore;

final class UsesActorStore
{
    public function __construct(private ActorStore $store) {}
}
