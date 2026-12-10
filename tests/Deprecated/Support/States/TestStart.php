<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\States;

use App\Deprecated\States\Contracts\StartPayload;
use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\References\SubjectReference;

/**
 * What a test's fixture state starts from: only the subject run it is about, none by default.
 */
final readonly class TestStart implements StartPayload
{
    public function __construct(public SubjectReference|NoSubject $subject = NoSubject::None) {}
}
