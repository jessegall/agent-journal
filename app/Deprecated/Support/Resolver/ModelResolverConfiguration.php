<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\Exceptions\EntryValueRefused;
use App\Deprecated\Support\Resolver\Scopes\IdScope;
use App\Deprecated\Support\Resolver\Scopes\PageScope;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\EntryPath;

/**
 * What a resolver does with the records it reads beyond its maker: keep them inside the scopes its class declares, in
 * the running entry, and read them under a lock, in its mode, or not.
 *
 * @deprecated
 */
final readonly class ModelResolverConfiguration
{
    /**
     * @param  Option<ReadLock>  $lock
     * @param  list<Scope>  $scopes  checked against the target when they were declared
     * @param  Option<ResolverContext>  $context  the running entry the scopes take their values from; set with them
     */
    public function __construct(
        public Option $lock,
        public array $scopes,
        public Option $context,
    ) {}

    public static function unlocked(): self
    {
        return new self(None::create(), [], None::create());
    }

    public static function lockedAs(ReadLock $mode): self
    {
        return new self(Some::create($mode), [], None::create());
    }

    /**
     * The same options, keeping the records inside the scopes, with the values the running entry gives.
     *
     * @param  list<Scope>  $scopes
     */
    public function withScopes(array $scopes, ResolverContext $context): self
    {
        return new self($this->lock, $scopes, Some::create($context));
    }

    /**
     * The id the scopes select one record by in the running entry, when one of them is an id scope.
     *
     * @return Option<string>
     */
    public function selectedId(): Option
    {
        foreach ($this->scopes as $scope) {
            if ($this->isIdScope($scope)) {
                return $scope->idIn($this->context->get());
            }
        }

        return None::create();
    }

    /**
     * The page the scopes read in the running entry, the first when none of them is a page scope.
     */
    public function selectedPage(): RecordPage
    {
        foreach ($this->scopes as $scope) {
            $source = $this->pageBinding($scope);

            if ($source !== null) {
                return $this->pageAt($source);
            }
        }

        return new RecordPage();
    }

    /**
     * The page the bind names in the running entry.
     *
     * @throws EntryValueRefused when the value there is no page
     */
    private function pageAt(EntryPath $source): RecordPage
    {
        $page = $this->context->get()->value($source);

        if (! $this->isRecordPage($page)) {
            throw EntryValueRefused::missing($source->path, $source->path);
        }

        return $page;
    }

    /** @phpstan-assert-if-true RecordPage $page */
    private function isRecordPage(mixed $page): bool
    {
        return $page instanceof RecordPage;
    }

    /** @phpstan-assert-if-true IdScope $scope */
    private function isIdScope(Scope $scope): bool
    {
        return $scope instanceof IdScope;
    }

    private function pageBinding(Scope $scope): EntryPath|null
    {
        if ($this->isBoundPageScope($scope) && $scope->source instanceof EntryPath) {
            return $scope->source;
        }

        return null;
    }

    /** @phpstan-assert-if-true =\App\Support\Resolver\Scopes\PageScope $scope */
    private function isBoundPageScope(Scope $scope): bool
    {
        return $scope instanceof PageScope && $scope->source instanceof EntryPath;
    }
}
