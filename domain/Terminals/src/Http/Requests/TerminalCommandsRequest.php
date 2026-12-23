<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Http\Requests\HookRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

#[Scoped]
final class TerminalCommandsRequest extends HookRequest
{
    /**
     * The commands of which something runs on the machine.
     *
     * @return list<string>
     */
    public function runningIds(): array
    {
        return $this->idsUnder('running');
    }

    /**
     * The commands that were over and of which the machine ended what still ran.
     *
     * @return list<string>
     */
    public function sweptIds(): array
    {
        return $this->idsUnder('swept');
    }

    /**
     * The ids under the name, which stand there with a comma between them; anything else is left out.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function idsUnder(string $name): array
    {
        $ids = explode(',', $this->string($name)->value());

        return array_values(array_unique(array_filter($ids, Str::isUlid(...))));
    }
}
