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
 * The repositories a user can choose for a new project, and why an account could not list its own.
 */
#[TypeScript]
final class RepositoryChoicesData extends JournalData
{
    /**
     * @param  list<RepositoryChoiceData>  $choices
     * @param  Option<string>  $failure
     */
    public function __construct(
        #[DataCollectionOf(RepositoryChoiceData::class)]
        public readonly array $choices = [],
        public readonly Option $failure = new None(),
    ) {}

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
        return new self([...$this->choices, ...$others->choices], $this->failure->orElse($others->failure));
    }
}
