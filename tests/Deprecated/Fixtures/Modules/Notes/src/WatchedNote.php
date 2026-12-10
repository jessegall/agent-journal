<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\Contracts\StartPayload;
use App\Deprecated\States\References\SubjectReference;

/**
 * What the note-watching state starts from: the subject run it watches, none by default.
 */
final readonly class WatchedNote implements StartPayload
{
    public function __construct(public SubjectReference|NoSubject $subject = NoSubject::None) {}
}
