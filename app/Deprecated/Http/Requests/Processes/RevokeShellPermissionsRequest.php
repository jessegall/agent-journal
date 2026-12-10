<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use App\Deprecated\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;
use App\Deprecated\Shell\Data\ShellPattern;
use App\Deprecated\Shell\Enums\ShellClass;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @deprecated
 */
#[Scoped]
final class RevokeShellPermissionsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'source' => [
                'required',
                'string',
                'max:255',
            ],
            'classes' => [
                'required_without:patterns',
                'array',
                'list',
                'max:32',
            ],
            'classes.*' => [
                'required',
                Rule::enum(ShellClass::class),
                'distinct',
            ],
            'patterns' => [
                'required_without:classes',
                'array',
                'list',
                'max:64',
            ],
            'patterns.*' => [
                'required',
                'array',
                'list',
                'min:1',
                'max:128',
            ],
            'patterns.*.*' => [
                'required',
                'string',
                'max:4096',
            ],
        ];
    }

    public function command(): RevokeShellPermissionsCommand
    {
        $source = $this->string('source')->toString();
        $classNames = array_values($this->array('classes'));
        $patternWords = array_values($this->array('patterns'));
        $classes = array_map(ShellClass::from(...), $classNames);
        $patterns = array_map(ShellPattern::ofWords(...), $patternWords);

        return new RevokeShellPermissionsCommand($source, $classes, $patterns);
    }
}
