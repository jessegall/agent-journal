<?php

declare(strict_types=1);

namespace App\Engine\Setups;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Setups\Contracts\SetupSource;
use App\Engine\Setups\Dto\AddedSetup;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Dto\SetupPosition;
use App\Engine\Setups\Dto\SetupStage;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;

/**
 * The setups of the journal, then those of the running extensions: the count, the way back, the way on and the skip of
 * each step follow from their stages. A stage whose route nobody serves is left out.
 */
#[Scoped]
final readonly class SetupRegistry
{
    /**
     * The key of the setup that makes the first account.
     */
    public const string FIRST_ACCOUNT = 'first-account';

    /**
     * The key of the setup that follows the first account.
     */
    public const string WELCOME = 'welcome';

    /**
     * The keys of the journal's own setups.
     */
    public const array OWN_KEYS = [self::FIRST_ACCOUNT, self::WELCOME];

    public function __construct(private Router $router, private Journal $journal) {}

    /**
     * Every setup a user can start from the settings, in order.
     *
     * @return list<Setup>
     */
    public function all(): array
    {
        $optional = array_filter($this->served(), static fn (Setup $setup): bool => $setup->isOptional);

        return array_values($optional);
    }

    /**
     * The journal's own setups it serves, in the order a new journal goes through them.
     *
     * @return list<Setup>
     */
    public function own(): array
    {
        return array_values(array_filter($this->journalSetups(), $this->isServed(...)));
    }

    /**
     * Every setup of a running extension with the domain that names it, also one that no page serves.
     *
     * @return list<AddedSetup>
     */
    public function added(): array
    {
        $sources = $this->journal->extensions()->implementing(SetupSource::class)->all();

        return array_map(self::addedOf(...), $sources);
    }

    /**
     * The setup of a running extension with the key; none for a key no extension adds.
     *
     * @param  string  $key
     * @return Option<AddedSetup>
     */
    public function ofExtension(string $key): Option
    {
        $found = array_find(
            $this->added(),
            fn (AddedSetup $added): bool => $added->setup->key === $key
                && $this->isServed($this->servedStagesOf($added)),
        );

        return Option::fromValue($found)->map(fn (AddedSetup $added): AddedSetup => new AddedSetup(
            $this->servedStagesOf($added),
            $added->domain,
        ));
    }

    /**
     * The setup whose last page the request shows; none for any other page.
     *
     * @param  Request  $request
     * @return Option<Setup>
     */
    public function endedBy(Request $request): Option
    {
        $matched = $request->route();
        $route = (string) $matched?->getName();
        $ended = array_find($this->served(), static fn (Setup $setup): bool => $setup->endRoute === $route);

        return Option::fromValue($ended);
    }

    /**
     * The setup of the key a user can start; none for a key the journal does not offer.
     *
     * @param  string  $key
     * @return Option<Setup>
     */
    public function find(string $key): Option
    {
        $setup = array_find($this->all(), static fn (Setup $setup): bool => $setup->key === $key);

        return Option::fromValue($setup);
    }

    /**
     * Where the page of a request stands in its setup; none for a page outside the stages.
     *
     * @param  Request  $request
     * @return Option<SetupPosition>
     */
    public function positionOf(Request $request): Option
    {
        $matched = $request->route();
        $route = (string) $matched?->getName();

        foreach ($this->served() as $setup) {
            $stage = $setup->stageOf($route);

            if ($stage->isDefined()) {
                return $stage->map(static fn (int $number): SetupPosition => new SetupPosition($setup, $number));
            }
        }

        return None::create();
    }

    /**
     * Every setup with the stages whose routes are served, without one that has no stage or no last page.
     *
     * @return list<Setup>
     */
    private function served(): array
    {
        $added = array_map($this->servedStagesOf(...), $this->added());

        return [...$this->own(), ...array_values(array_filter($added, $this->isServed(...)))];
    }

    /**
     * The journal's own setups with their stages.
     *
     * @return list<Setup>
     */
    private function journalSetups(): array
    {
        $accountStages = [
            SetupStage::at('setup.name'),
            SetupStage::at('setup.email'),
            SetupStage::at('setup.password'),
            SetupStage::at('setup.security'),
            SetupStage::at('setup.scan'),
            SetupStage::at('setup.codes'),
        ];

        // The second stage makes the project, so it starts again from the first.
        $welcomeStages = [
            SetupStage::at('setup.connect'),
            SetupStage::ofPages('setup.connect.*', startRoute: 'setup.connect'),
            SetupStage::at('setup.connected'),
            SetupStage::at('setup.accounts'),
        ];

        return [
            new Setup(
                self::FIRST_ACCOUNT,
                __('core.engine.setups.registry.served.title.first_account'),
                $this->servedOf($accountStages),
                'setup.done',
                isOptional: false,
            ),
            new Setup(
                self::WELCOME,
                __('core.engine.setups.registry.served.title.welcome_setup'),
                $this->servedOf($welcomeStages),
                'setup.ready',
                isOptional: true,
            ),
        ];
    }

    /**
     * The extension's setup with the stages whose routes are served.
     */
    private function servedStagesOf(AddedSetup $added): Setup
    {
        return $added->setup->withStages($this->servedOf($added->setup->stages));
    }

    /**
     * What a source adds; an extension's setup can always be skipped.
     *
     * @param  JournalClass<SetupSource>  $source
     * @return AddedSetup
     */
    private static function addedOf(JournalClass $source): AddedSetup
    {
        return new AddedSetup($source->make()->setup()->asOptional(), $source->owner);
    }

    /**
     * The stages whose start is served.
     *
     * @param  list<SetupStage>  $stages
     * @return list<SetupStage>
     */
    private function servedOf(array $stages): array
    {
        $served = array_filter($stages, fn (SetupStage $stage): bool => $this->router->has($stage->startRoute));

        return array_values($served);
    }

    /**
     * Whether the setup has a stage and its last page.
     */
    private function isServed(Setup $setup): bool
    {
        return $setup->stages !== [] && $this->router->has($setup->endRoute);
    }
}
