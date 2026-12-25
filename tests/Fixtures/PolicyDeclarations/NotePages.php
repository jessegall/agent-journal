<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyDeclarations;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use Tests\Fixtures\PolicyDeclarations\Models\Note;
use Tests\Fixtures\PolicyDeclarations\Models\Sheet;

#[Policy(Note::class, Authorize::Read)]
final class ShowNotePage {}

#[Policy(Note::class, Authorize::Delete)]
final class DeleteNotePage {}

#[Policy(Sheet::class, Authorize::Read)]
final class ShowSheetPage {}

#[Policy(Sheet::class, Authorize::Delete)]
final class DeleteSheetPage {}
