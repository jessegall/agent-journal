<?php

declare(strict_types=1);

namespace App\Engine\Setups;

use App\Engine\Setups\Dtos\Setup;
use Illuminate\Routing\Router;
use PhpOption\Option;

/**
 * The setups the journal offers whose first stage is served: the welcome setup connects a project and an account.
 */
final readonly class SetupRegistry
{
    /**
     * The key of the setup that follows the first account.
     */
    public const string WELCOME = 'welcome';

    /**
     * The route of each stage of the welcome setup: connect a project, link its folder, the projects connected and
     * the accounts. Its second stage starts again from the first, which makes the project it links.
     *
     * @var list<string>
     */
    private const array WELCOME_STAGES = [
        'setup.connect',
        'setup.connect',
        'setup.connected',
        'setup.accounts',
    ];

    public function __construct(private Router $router) {}

    /**
     * Every setup the journal offers, in order.
     *
     * @return list<Setup>
     */
    public function all(): array
    {
        return array_filter([new Setup(self::WELCOME, 'Welcome setup', self::WELCOME_STAGES)], $this->isServed(...));
    }

    /**
     * The setup of the key; none for a key the journal does not offer.
     *
     * @return Option<Setup>
     */
    public function find(string $key): Option
    {
        $matches = array_filter($this->all(), static fn (Setup $setup): bool => $setup->key === $key);

        return Option::fromValue($matches[array_key_first($matches)] ?? null);
    }

    /**
     * Whether every stage of the setup has its route.
     */
    private function isServed(Setup $setup): bool
    {
        return $this->router->has($setup->stageRoutes);
    }
}
