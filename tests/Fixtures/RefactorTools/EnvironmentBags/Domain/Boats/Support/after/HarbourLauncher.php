<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnvironmentBags\Domain\Boats\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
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
        $this->runner->run('boat', (new EnvironmentVariableBag())->with('HARBOUR', $harbour)->with('TIDE', self::TIDE));

        $environment = (new EnvironmentVariableBag())->with('MODE', 'launch');

        foreach ($flags as $flag) {
            $environment = $environment->with('FLAG', $flag);
        }

        $this->runner->run('boat', $environment);
        $this->runner->run('boat', ['MODE' => 'dock', ...$flags]);

        return new BoatStart('boat', (new EnvironmentVariableBag())->with('HARBOUR', $harbour));
    }

    /**
     * The mode the boat was started in, and its harbour or none.
     *
     * @return list<string>
     */
    public function modeOf(BoatStart $start): array
    {
        return [$start->environment->valueOf('MODE')->get(), $start->environment->valueOf('HARBOUR')->getOrElse('none')];
    }
}
