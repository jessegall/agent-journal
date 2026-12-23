<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class DocumentRevisionRequest extends DocumentRequest {}
