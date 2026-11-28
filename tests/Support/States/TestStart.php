<?php

declare(strict_types=1);

namespace Tests\Support\States;

use App\Engine\Enums\NoSubject;
use App\Stacks\Contracts\StartPayload;
use App\Stacks\References\SubjectReference;

/**
 * What a test's fixture state starts from: only the subject run it is about, none by default.
 */
final readonly class TestStart implements StartPayload
{
    public function __construct(public SubjectReference|NoSubject $subject = NoSubject::None) {}
}
