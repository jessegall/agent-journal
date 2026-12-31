<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\CoreClassRegistry;
use App\Engine\Bus\Command;
use App\Engine\Dispatching\JournalWorker;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\States\ActorState;
use Closure;
use Laravel\Mcp\Server\Tool;
use Override;

/**
 * Reads what the journal itself and every running domain name in their Registers, each list once: the journal's own
 * first, then in the order the domains start. A class that needs a domain that is off is left out.
 */
final class Journal implements Contracts\Journal
{
    /**
     * The models, once read.
     *
     * @var ClassSelection<DomainModel>
     */
    private ClassSelection $models;

    /**
     * The extensions, once read.
     *
     * @var ClassSelection<object>
     */
    private ClassSelection $extensions;

    /**
     * The commands, once read.
     *
     * @var ClassSelection<Command>
     */
    private ClassSelection $commands;

    /**
     * The tools, once read.
     *
     * @var ClassSelection<Tool>
     */
    private ClassSelection $tools;

    /**
     * The states, once read.
     *
     * @var ClassSelection<ActorState>
     */
    private ClassSelection $states;

    /**
     * The pages, once read.
     *
     * @var ClassSelection<object>
     */
    private ClassSelection $pages;

    /**
     * The dispatchers, once read.
     *
     * @var ClassSelection<JournalWorker>
     */
    private ClassSelection $dispatchers;

    /**
     * The running domains, once read.
     *
     * @var ClassSelection<Domain>
     */
    private ClassSelection $running;

    /**
     * Every class of every kind, once read.
     *
     * @var ClassSelection<object>
     */
    private ClassSelection $everything;

    /**
     * What each owner registers, once read.
     *
     * @var array<class-string<Domain>|JournalClass::ENGINE, Registers>
     */
    private array $registrations;

    public function __construct(
        private readonly DomainRegistry $domains,
        private readonly ReflectorFactory $reflectors,
        private readonly DomainClassFacts $facts = new DomainClassFacts(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function domains(): ClassSelection
    {
        return $this->running ??= $this->runningDomains();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function models(): ClassSelection
    {
        return $this->models ??= $this->listedBy(static fn (Registers $named): array => $named->models);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): ClassSelection
    {
        return $this->extensions ??= $this->listedBy(static fn (Registers $named): array => $named->extensions);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): ClassSelection
    {
        return $this->commands ??= $this->listedBy(static fn (Registers $named): array => $named->commands);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): ClassSelection
    {
        return $this->tools ??= $this->listedBy(static fn (Registers $named): array => $named->tools);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function states(): ClassSelection
    {
        return $this->states ??= $this->listedBy(static fn (Registers $named): array => $named->states);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pages(): ClassSelection
    {
        return $this->pages ??= $this->listedBy(static fn (Registers $named): array => $named->pages);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatchers(): ClassSelection
    {
        return $this->dispatchers ??= $this->listedBy(static fn (Registers $named): array => $named->dispatchers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classes(): ClassSelection
    {
        return $this->everything ??= ClassSelection::joined(
            $this->models(),
            $this->commands(),
            $this->tools(),
            $this->states(),
            $this->pages(),
            $this->extensions(),
            $this->dispatchers(),
        );
    }

    /**
     * The classes of one kind that every owner names, without those that need a domain that is off.
     *
     * @template T of object
     *
     * @param  Closure(Registers): array<array-key, class-string<T>>  $namesOf
     * @return ClassSelection<T>
     */
    private function listedBy(Closure $namesOf): ClassSelection
    {
        $classes = [];

        foreach ($this->registrations() as $owner => $registers) {
            foreach (array_filter($namesOf($registers), $this->domains->loads(...)) as $type => $name) {
                $classes[] = new JournalClass($name, $owner, Option::when(is_string($type), $type));
            }
        }

        return new ClassSelection($classes);
    }

    /**
     * The class of each running domain.
     *
     * @return ClassSelection<Domain>
     */
    private function runningDomains(): ClassSelection
    {
        $classes = array_map(
            static fn (Domain $domain): JournalClass => new JournalClass($domain::class, $domain::class),
            $this->domains->domains(),
        );

        return new ClassSelection($classes);
    }

    /**
     * What the journal itself and each running domain register, by their owner.
     *
     * @return array<class-string<Domain>|JournalClass::ENGINE, Registers>
     */
    private function registrations(): array
    {
        if (isset($this->registrations)) {
            return $this->registrations;
        }

        $registrations = [
            JournalClass::ENGINE => $this->facts->registrationOf(CoreClassRegistry::class, $this->reflectors),
        ];

        foreach ($this->domains()->all() as $domain) {
            $registrations[$domain->name] = $this->facts->registrationOf($domain->name, $this->reflectors);
        }

        return $this->registrations = $registrations;
    }
}
