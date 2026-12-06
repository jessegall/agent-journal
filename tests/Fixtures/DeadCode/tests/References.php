<?php

declare(strict_types=1);

use App\OnlyTested;
use App\Supported;

use function App\testedFunction;

new OnlyTested();
new Supported()->testedMethod();
new Supported()->seededMethod();
testedFunction();
route('fixture.linked');
