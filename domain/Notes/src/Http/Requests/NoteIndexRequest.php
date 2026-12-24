<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class NoteIndexRequest extends NoteRequest {}
