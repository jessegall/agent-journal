<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnvironmentBags\Domain\Boats\Support;

/**
 * Launches boats from the harbour.
 */
final class HarbourLauncher
{
    /**
     * The tide every boat leaves on.
     */
    private const string TIDE = 'high';

    public function __construct(private BoatRunner $runner) {}

    /**
     * Launches the boat from the harbour, with its flag when it has one.
     *
     * @param  string  $harbour
     * @param  list<string>  $flags
     * @return BoatStart
     */
    public function launch(string $harbour, array $flags): BoatStart
    {
        $this->runner->run('boat', ['HARBOUR' => $harbour, 'TIDE' => self::TIDE]);

        $environment = ['MODE' => 'launch'];

        foreach ($flags as $flag) {
            $environment['FLAG'] = $flag;
        }

        $this->runner->run('boat', $environment);
        $this->runner->run('boat', ['MODE' => 'dock', ...$flags]);

        return new BoatStart('boat', ['HARBOUR' => $harbour]);
    }

    /**
     * The mode the boat was started in, and its harbour or none.
     *
     * @return list<string>
     */
    public function modeOf(BoatStart $start): array
    {
        return [$start->environment['MODE'], $start->environment['HARBOUR'] ?? 'none'];
    }
}
