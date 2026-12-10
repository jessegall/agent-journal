<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Records\Contracts\ReferenceRecognizer;
use App\Deprecated\Search\Contracts\SearchProvider;
use App\Deprecated\Support\SearchSource;
use Illuminate\Contracts\Container\Container;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SearchText;

/**
 * A searchable as the registry published it: the domain that owns it, its qualified key such as tasks.task, and
 * the declaration itself.
 *
 * @deprecated
 */
final class DeclaredSearchable extends Dto
{
    public function __construct(
        public readonly string $owner,
        public readonly string $qualifiedKey,
        public readonly SearchSource $searchable,
    ) {}

    /**
     * The provider that searches this source, built when a search reaches it.
     */
    public function provider(Container $container): SearchProvider
    {
        return $this->searchable->providerFrom($container);
    }

    /**
     * The recognizer of this source's complete references, when it declares one.
     */
    public function recognizer(Container $container): ReferenceRecognizer|null
    {
        return $this->searchable->recognizerFrom($container);
    }

    public function label(): string
    {
        return $this->searchable->label;
    }

    /**
     * The source as the user reads it: Tasks (tasks.task).
     */
    public function display(): string
    {
        return "{$this->searchable->label} ({$this->qualifiedKey})";
    }

    public function hasLabel(string $input): bool
    {
        return SearchText::fold(trim($input)) === SearchText::fold($this->searchable->label);
    }

    /**
     * Whether its key, or its label in folded form, starts with the prefix.
     */
    public function startsWith(string $prefix): bool
    {
        return str_starts_with($this->qualifiedKey, $prefix)
            || str_starts_with(SearchText::fold($this->searchable->label), SearchText::fold($prefix));
    }
}
