<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\OptionalDomains\Domain\Zebras\ZebraStallPage;

Route::get(ZebraStallPage::ROUTE, ZebraStallPage::class);
