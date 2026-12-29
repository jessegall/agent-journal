<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request for the extension's list of notes.
 */
#[Scoped]
final class NotesIndexRequest extends FormRequest {}
