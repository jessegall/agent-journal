<?php

declare(strict_types=1);

namespace Tests\Fixtures\PasswordMarks\Marked;

use App\Engine\Bus\Attributes\PasswordRequired;
use App\Http\Pages\PageObject;
use Illuminate\Foundation\Http\FormRequest;

final class ShelfRequest extends FormRequest {}

// A mark on a controller.
#[PasswordRequired('core.words.clear')]
final class ClearShelfController
{
    public function __invoke(ShelfRequest $request, SecondShelfRequest $second): void {}
}

final class EmptyShelfController
{
    #[PasswordRequired('core.words.clear')]
    public function __invoke(ShelfRequest $request): void {}
}

#[PasswordRequired('core.words.clear')]
final class ShelfPage extends PageObject {}

#[PasswordRequired('core.words.clear')]
final class SecondShelfRequest extends FormRequest {}
