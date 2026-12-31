<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChangingChoices;

use App\Engine\Bus\Contracts\BusMessage;

interface ChoiceEvent extends BusMessage {}
