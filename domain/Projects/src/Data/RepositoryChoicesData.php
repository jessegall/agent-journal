<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The repositories a user can choose for a new project, and why an account could not list its own, or not yet.
 */
#[TypeScript]
final class RepositoryChoicesData extends JournalData
{
    /**
     * @param  list<RepositoryChoiceData>  $choices
     * @param  Option<string>  $failure
     * @param  Option<string>  $loading  what shows while a list is still read
     */
    public function __construct(
        #[DataCollectionOf(RepositoryChoiceData::class)]
        public readonly array $choices = [],
        public readonly Option $failure = new None(),
        public readonly Option $loading = new None(),
    ) {}

    /**
     * No repository yet, as an account's list is still read.
     */
    public static function pending(string $line): self
    {
        return new self([], new None(), new Some($line));
    }

    /**
     * No repository, as the account could not list its own.
     */
    public static function failed(string $reason): self
    {
        return new self([], new Some($reason));
    }

    /**
     * These choices with the others after them, and the first reason why some are missing.
     */
    public function joinedWith(self $others): self
    {
        return new self(
            [...$this->choices, ...$others->choices],
            $this->failure->orElse($others->failure),
            $this->loading->orElse($others->loading),
        );
    }
}
