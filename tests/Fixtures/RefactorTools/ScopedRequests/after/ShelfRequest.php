<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ScopedRequests;

use ArrayObject;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

abstract class ShelfRequest extends FormRequest {}

#[Scoped]
final class MarkedShelfRequest extends FormRequest {}

final class Shelf extends ArrayObject {}

#[Scoped]
final class ShowShelfRequest extends FormRequest {}

#[Scoped]
final class StoreShelfRequest extends ShelfRequest {}
