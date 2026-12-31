<?php

declare(strict_types=1);

namespace Tests\Fixtures\PasswordMarks\Right;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Bus\Command;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Contracts\RequiresPassword;
use Illuminate\Foundation\Http\FormRequest;

#[PageCommand]
#[PasswordRequired('core.words.clear')]
final readonly class ClearShelfCommand extends Command {}

#[PasswordRequired('core.words.clear')]
class MarkedShelfRequest extends FormRequest {}

final class ExtendedShelfRequest extends MarkedShelfRequest {}

final class NamedShelfRequest extends FormRequest implements RequiresPassword
{
    public function confirmedAction(): string
    {
        return 'Clear Fiction';
    }
}

final readonly class ClearShelfController
{
    public function __construct(private PageCommandDispatcher $commands) {}

    public function __invoke(ExtendedShelfRequest $request): void
    {
        $this->commands->dispatch(new ClearShelfCommand());
    }
}

final class EmptyShelfController
{
    public function __invoke(NamedShelfRequest $request): void {}
}
