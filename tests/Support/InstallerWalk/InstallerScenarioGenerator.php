<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * Makes the scenarios of the installer from its screens and its worlds: each world walked through as a user goes
 * on, Esc while each step of the install runs, and each move of each screen once, so a new screen or key is walked as
 * soon as its JSON exists.
 */
final class InstallerScenarioGenerator
{
    /**
     * The Docker call each step of the install makes, by the step's name on the progress screen; holding it keeps the
     * step running while Esc is pressed.
     */
    private const array STEP_CALLS = [
        'Preparing' => 'info --format {{.SecurityOptions}}',
        'Downloading' => 'compose pull --ignore-buildable',
        'Installing' => 'compose up -d --wait postgres',
        'Setting up the database' => 'compose exec -T app php artisan migrate --force',
    ];

    /**
     * Every scenario, by its name.
     *
     * @return array<string, InstallerScenario>
     */
    public static function scenarios(): array
    {
        $scenarios = [];

        foreach (InstallerWorld::cases() as $world) {
            $scenarios[] = new InstallerScenario("{$world->value}: walked through", new InstallerRoute($world));
        }

        foreach (self::STEP_CALLS as $step => $call) {
            $scenarios[] = new InstallerScenario("Esc while {$step}", InstallerRoute::quittingDuring($call));
        }

        foreach (InstallerScreenRegistry::all() as $screen) {
            foreach ($screen->moves as $move) {
                $scenarios[] = new InstallerScenario("{$screen->key}: {$move->label}", screen: $screen->key, move: $move->key);
            }
        }

        return array_column(array_map(self::named(...), $scenarios), 1, 0);
    }

    /**
     * The scenario with its name before it.
     *
     * @param  InstallerScenario  $scenario
     * @return array{0: string, 1: InstallerScenario}
     */
    private static function named(InstallerScenario $scenario): array
    {
        return [
            $scenario->name,
            $scenario,
        ];
    }
}
