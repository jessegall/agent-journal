<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Data\Contracts\StagedData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use Closure;
use Illuminate\Database\Connection;
use Override;
use SensitiveParameter;

/**
 * A key sealed before its command's transaction, erased again unless a saved change took it.
 *
 * @template TMade
 */
final class StagedSeal implements StagedData
{
    /**
     * @var Option<TMade>
     */
    private Option $made;

    /**
     * The references sealed for what is made now.
     *
     * @var list<string>
     */
    private array $references = [];

    /**
     * The references nothing will take.
     *
     * @var list<string>
     */
    private array $unused = [];

    private bool $isKept = false;

    /**
     * @param  SecretStorage  $secrets
     * @param  Connection  $database
     * @param  Closure(Closure(string, string): string): Option<TMade>  $make  seals with the closure it is given; none
     *                                                                         when there is nothing to seal
     */
    public function __construct(
        private readonly SecretStorage $secrets,
        private readonly Connection $database,
        private readonly Closure $make,
    ) {
        $this->made = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stage(): void
    {
        if ($this->made->isEmpty()) {
            $this->made = ($this->make)($this->seal(...));
        }
    }

    /**
     * What was made with the sealed key, which stays once the running transaction commits.
     *
     * @return Option<TMade>
     */
    public function take(): Option
    {
        $this->stage();

        if ($this->made->isDefined()) {
            $this->database->afterCommit($this->keep(...));
        }

        return $this->made;
    }

    /**
     * The same, made again when the records changed since it was made.
     *
     * @param  Closure(TMade): bool  $fits
     * @return Option<TMade>
     */
    public function takeWhen(Closure $fits): Option
    {
        if ($this->made->filter($fits)->isEmpty()) {
            $this->setAside();
        }

        return $this->take();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dropStaged(): void
    {
        if (! $this->isKept) {
            $this->setAside();
        }

        foreach ($this->unused as $reference) {
            rescue(fn () => $this->secrets->erase($reference));
        }

        $this->unused = [];
    }

    /**
     * Marks what was sealed as saved.
     */
    private function keep(): void
    {
        $this->isKept = true;
    }

    /**
     * Gives up what is made now, so its keys are erased and the next one is made anew.
     */
    private function setAside(): void
    {
        $this->unused = [...$this->unused, ...$this->references];
        $this->references = [];
        $this->made = new None();
    }

    /**
     * Seals one key and remembers its reference.
     */
    private function seal(#[SensitiveParameter] string $secret, string $owner): string
    {
        $reference = $this->secrets->seal($secret, $owner);

        $this->references[] = $reference;

        return $reference;
    }
}
