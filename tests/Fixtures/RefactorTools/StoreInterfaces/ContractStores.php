<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StoreInterfaces;

/** A store that has its interface through its own contract. */
final readonly class BenchesStore implements Contracts\BenchesStore {}

/** An API that has its interface through its own contract. */
final readonly class StoolsApi implements Contracts\StoolsApi {}
