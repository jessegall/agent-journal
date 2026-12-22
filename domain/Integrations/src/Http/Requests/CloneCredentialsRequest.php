<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Git's request for a login, as the clone's credential script passes it on: the clone's token and Git's key=value lines.
 */
#[Scoped]
final class CloneCredentialsRequest extends FormRequest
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
     * The digest of the token the credential script sent.
     */
    public function tokenDigest(): string
    {
        return hash('sha256', (string) $this->bearerToken());
    }

    /**
     * Whether Git requests the login of that repository on GitHub.
     */
    public function isFor(string $repository): bool
    {
        $lines = $this->linesOfGit();

        return isset(
            $lines['host'],
            $lines['path'],
        ) && $lines['host'] === 'github.com' && $lines['path'] === "{$repository}.git";
    }

    /**
     * Git's request as key and value.
     *
     * @return array<string, string>
     */
    private function linesOfGit(): array
    {
        $lines = [];

        foreach (explode("\n", (string) $this->getContent()) as $line) {
            [$key, $value] = explode('=', "{$line}=", 2);

            $lines[trim($key)] = rtrim($value, "=\r");
        }

        return $lines;
    }
}
