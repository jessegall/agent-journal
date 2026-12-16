<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A request a Git credential support method passes on: Git's key=value lines, read as they are.
 */
abstract class CredentialHelperRequest extends FormRequest
{
    /**
     * Git's lines are read as they are; nothing is validated as a form.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Git's request as key and value.
     *
     * @return array<string, string>
     */
    protected function linesOfGit(): array
    {
        $lines = [];

        foreach (explode("\n", (string) $this->getContent()) as $line) {
            [$key, $value] = explode('=', "{$line}=", 2);

            $lines[trim($key)] = rtrim($value, "=\r");
        }

        return $lines;
    }
}
