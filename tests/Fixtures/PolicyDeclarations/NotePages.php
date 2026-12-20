<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyDeclarations;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use Tests\Fixtures\PolicyDeclarations\Models\Note;

#[Policy(Note::class, Authorize::Read)]
final class ShowNotePage {}

#[Policy(Note::class, Authorize::Delete)]
final class DeleteNotePage {}
