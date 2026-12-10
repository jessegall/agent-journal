<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Domains\ScriptCatalogue;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Registry;
use Domain\Scripts\Contracts\ScriptKeywordDefinition as ScriptKeywordDefinitionContract;
use Domain\Scripts\Contracts\ScriptKeywordRegistry as ScriptKeywordRegistryContract;
use Domain\Scripts\Contracts\ScriptStatement;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Dtos\RegisteredKeyword;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Enums\KeywordCategory;
use Domain\Scripts\Exceptions\ScriptDefinitionRefused;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class ScriptKeywordRegistry implements ScriptKeywordRegistryContract
{
    /**
     * @var Registry<RegisteredKeyword>
     */
    private Registry $keywords;

    public function __construct(private Container $container, private ReflectorFactory $reflectors)
    {
        $this->keywords = Registry::once(
            ScriptDefinitionRefused::unknown(...),
            ScriptDefinitionRefused::duplicate(...),
        );
    }

    public function registerOwned(string $owner, ScriptKeywordDefinitionContract $keyword): void
    {
        if ($this->isCoreOwner($owner)) {
            throw ScriptDefinitionRefused::invalidOwner($owner);
        }

        if ($this->hasNonStatementKeyword($keyword)) {
            throw ScriptDefinitionRefused::invalidKeyword($keyword->token());
        }

        $this->store($owner, $keyword);
    }

    public function register(ScriptKeywordDefinition $keyword): void
    {
        $this->store('Core', $keyword);
    }

    private function store(string $owner, ScriptKeywordDefinitionContract $keyword): void
    {
        $token = $keyword->token();

        if ($this->hasInvalidToken($token)) {
            throw ScriptDefinitionRefused::invalidKeyword($token);
        }

        if ($this->isScriptKeywordDefinition($keyword)) {
            $this->validateDefinition($keyword);
        }

        $this->keywords->put($token, new RegisteredKeyword($keyword, $owner));
    }

    private function validateDefinition(ScriptKeywordDefinition $keyword): void
    {
        if ($keyword->category === KeywordCategory::Statement) {
            if (! $keyword->form->isStatement()) {
                throw ScriptDefinitionRefused::invalidKeyword($keyword->token());
            }

            $this->assertPorts($keyword);

            return;
        }

        if ($keyword->category === KeywordCategory::Trigger) {
            $this->trigger($keyword);
        }
    }

    public function get(string $token): RegisteredKeyword
    {
        return $this->keywords->get($token);
    }

    /**
     * @return Option<RegisteredKeyword>
     */
    public function find(string $token): Option
    {
        return $this->keywords->find($token);
    }

    /**
     * @return list<RegisteredKeyword>
     */
    public function all(): array
    {
        return array_values($this->keywords->all());
    }

    public function isAvailable(RegisteredKeyword $keyword): bool
    {
        return $this->container->make(ScriptCatalogue::class)->offersFrom($keyword->owner);
    }

    public function statement(ScriptKeywordDefinition $keyword): ScriptStatement
    {
        return $this->implementationOf($keyword, ScriptStatement::class);
    }

    /**
     * The ports a statement of this keyword leaves by; other keywords leave by none.
     *
     * @return list<string>
     */
    public function portsOf(ScriptKeywordDefinition $keyword): array
    {
        if ($keyword->category !== KeywordCategory::Statement) {
            return [];
        }

        return $this->statement($keyword)->flow()->ports;
    }

    /**
     * The statement that runs an instruction of this keyword.
     */
    public function statementFor(string $token): ScriptStatement
    {
        $definition = $this->get($token)->definition;

        if (! $this->isScriptKeyword($definition)) {
            throw ScriptDefinitionRefused::invalidKeyword($token);
        }

        return $this->statement($definition);
    }

    public function trigger(ScriptKeywordDefinition $keyword): ScriptTrigger
    {
        return $this->implementationOf($keyword, ScriptTrigger::class);
    }

    private function assertPorts(ScriptKeywordDefinition $keyword): void
    {
        $ports = $this->statement($keyword)->flow()->ports;

        if ($this->hasInvalidPorts($ports)) {
            throw ScriptDefinitionRefused::invalidKeyword($keyword->token);
        }
    }

    /**
     * The keyword's implementation made from the container, refused unless it is of the type the caller runs.
     *
     * @template TImplementation of object
     *
     * @param  class-string<TImplementation>  $type
     * @return TImplementation
     *
     * @throws ScriptDefinitionRefused
     */
    private function implementationOf(ScriptKeywordDefinition $keyword, string $type): object
    {
        if ($this->hasInvalidImplementation($keyword, $type)) {
            throw ScriptDefinitionRefused::invalidKeyword($keyword->token);
        }

        $implementation = $this->container->make($keyword->implementation);

        if (! $this->reflectors->make($type)->isInstance($implementation)) {
            throw ScriptDefinitionRefused::invalidKeyword($keyword->token);
        }

        return $implementation;
    }

    /** @phpstan-assert-if-true ScriptKeywordDefinition $keyword */
    private function isScriptKeywordDefinition(ScriptKeywordDefinitionContract $keyword): bool
    {
        return $keyword instanceof ScriptKeywordDefinition;
    }

    /** @phpstan-assert-if-false !='' $owner */
    private function isCoreOwner(string $owner): bool
    {
        return $owner === '' || strcasecmp($owner, 'Core') === 0;
    }

    /** @phpstan-assert-if-true =\Domain\Scripts\Dtos\ScriptKeywordDefinition $keyword */
    private function hasNonStatementKeyword(ScriptKeywordDefinitionContract $keyword): bool
    {
        return $keyword instanceof ScriptKeywordDefinition && $keyword->category !== KeywordCategory::Statement;
    }

    private function hasInvalidToken(string $token): bool
    {
        return preg_match('/^[A-Z][A-Z0-9_]*$/D', $token) !== 1;
    }

    /** @phpstan-assert-if-true ScriptKeywordDefinition $definition */
    private function isScriptKeyword(ScriptKeywordDefinitionContract $definition): bool
    {
        return $definition instanceof ScriptKeywordDefinition;
    }

    /**
     * @param  array<array-key, mixed>  $ports
     *
     * @phpstan-assert-if-false !=array{} $ports
     */
    private function hasInvalidPorts(array $ports): bool
    {
        return $ports === [] || count(array_unique($ports)) !== count($ports);
    }

    /** @param  class-string  $type */
    private function hasInvalidImplementation(ScriptKeywordDefinition $keyword, string $type): bool
    {
        return $keyword->implementation === null || ! $this->reflectors->isSubclassOf($keyword->implementation, $type);
    }
}
