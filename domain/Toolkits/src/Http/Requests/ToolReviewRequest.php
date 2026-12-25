<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What the form of a new tool takes: what is filled in so far.
 */
#[Scoped]
final class ToolReviewRequest extends FormRequest
{
    /**
     * The checks of the form's values.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'draft' => ['nullable', 'string', 'max:8000'],
            'tool' => ['array'],
            'tool.name' => ['nullable', 'string', 'max:120'],
            'tool.step' => ['nullable', 'string', 'max:120'],
            'tool.commands' => ['array', 'max:16'],
            'tool.commands.*.name' => ['nullable', 'string', 'max:120'],
            'tool.commands.*.program' => ['required', 'string', 'max:120'],
            'tool.arguments' => ['array', 'max:16'],
            'tool.arguments.*' => ['string', 'max:500'],
        ];
    }

    /**
     * The draft as the form names it.
     */
    public function draft(): string
    {
        return $this->string('draft')->toString();
    }

    /**
     * The name filled in, without the spaces around it; none before there is one.
     *
     * @return Option<string>
     */
    public function toolName(): Option
    {
        return Option::fromValue($this->string('tool.name')->trim()->toString());
    }

    /**
     * The key of the install step chosen; none before one is.
     *
     * @return Option<string>
     */
    public function step(): Option
    {
        return Option::fromValue($this->string('tool.step')->toString());
    }

    /**
     * The names of the commands in their order, without the spaces around them.
     *
     * @return list<string>
     */
    public function commandNames(): array
    {
        $names = [];

        foreach ($this->array('tool.commands') as $command) {
            $names[] = trim((string) $command['name']);
        }

        return $names;
    }

    /**
     * The program of the install step each command runs, by the name of the command.
     *
     * @return array<string, string>
     */
    public function commands(): array
    {
        $programs = array_column($this->array('tool.commands'), 'program');

        return array_combine($this->commandNames(), $programs);
    }

    /**
     * What the check of the tool runs its first command with.
     *
     * @return list<string>
     */
    public function arguments(): array
    {
        return array_values($this->array('tool.arguments'));
    }
}
