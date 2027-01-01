<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Support\MachineMark;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A program of a user's machine taking one waiting start: the run and version it saw, and the digest of the token it made.
 */
#[Scoped]
final class TakeWaitingStartRequest extends TerminalRequest
{
    /**
     * Every value is required.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // A dash for an agent that never had a run.
            'previousRun' => ['required', 'regex:/^([0-9a-zA-Z]{26}|-)$/'],
            'version' => ['required', 'integer', 'min:1'],
            'token_digest' => ['required', 'regex:/^[0-9a-f]{64}$/'],
        ];
    }

    /**
     * The digest of the machine's mark; not found without one.
     */
    public function machineDigest(): string
    {
        return MachineMark::in($this)->getOrThrow(new NotFoundHttpException());
    }

    /**
     * @return string
     */
    public function previousRunId(): string
    {
        return $this->string('previousRun')->value();
    }

    /**
     * @return int
     */
    public function version(): int
    {
        return $this->integer('version');
    }

    /**
     * @return string
     */
    public function tokenHash(): string
    {
        return $this->string('token_digest')->value();
    }
}
