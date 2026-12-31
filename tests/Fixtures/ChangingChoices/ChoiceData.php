<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChangingChoices;

use App\Http\Attributes\ChangedBy;

#[ChangedBy(ChoiceEvent::class)]
final class ChoiceData {}
