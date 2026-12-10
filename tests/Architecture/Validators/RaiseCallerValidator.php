<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Bus\Attributes\Listeners\InCommandTransaction as TransactionListener;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\RaiseCallerScan;
use Tests\Architecture\Support\TransitionCallScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A call of a model transition that raises a fact stands inside a unit: its file is reached from a command's handler,
 * its class is a transaction listener or it is a model. Any other caller raises a fact nobody collects.
 * The files each handler reaches are known only to the running application: the walk finds the calls of no model and
 * no transaction listener, and outsideReach() drops those in a file a handler reaches.
 *
 * @phpstan-import-type TransitionCall from TransitionCallScan
 *
 * @extends ArchitectureValidator<TransitionCall>
 */
final readonly class RaiseCallerValidator extends ArchitectureValidator
{
    private TransitionCallScan $calls;

    /**
     * @var list<string>
     */
    private array $transitions;

    private string $projectRoot;

    /**
     * @var class-string
     */
    private string $transactionListenerAttribute;

    // ----------[ Rule ]----------

    /**
     * @param  list<string>|null  $transitions  each migrated transition as Class::method, those the project lists
     *                                          when none
     * @param  class-string|null  $transactionListenerAttribute  the project's when none
     * @param  string|null  $projectRoot  the folder the paths of the faults count from, the project when none
     */
    public function __construct(
        array|null $transitions = null,
        string|null $transactionListenerAttribute = null,
        string|null $projectRoot = null,
    ) {
        $this->projectRoot = $projectRoot ?? base_path();
        $this->transitions = $transitions ?? RaiseCallerScan::migrated($this->projectRoot);
        $this->transactionListenerAttribute = $transactionListenerAttribute ?? TransactionListener::class;
        $this->calls = new TransitionCallScan($this->transitions);
    }

    public function key(): string
    {
        return 'raise-callers:2-'.md5(implode(',', $this->transitions).$this->transactionListenerAttribute);
    }

    public function codeFiles(): array
    {
        return $this->calls->codeFiles();
    }

    public function collect(ParsedFile $file): array
    {
        return $this->calls->collect($file);
    }

    /**
     * Each call of a migrated transition from a class that is no model and no transaction listener, with its path
     * from the root and the fault it is unless a handler reaches the file.
     *
     * @param  array<string, list<TransitionCall>>  $facts
     * @return list<array{path: string, fault: string}>
     */
    public function validate(array $facts): array
    {
        $candidates = [];

        foreach ($facts as $path => $calls) {
            $relative = substr($path, strlen($this->projectRoot) + 1);

            foreach ($calls as $call) {
                $candidate = $this->candidateOf($relative, $call);

                if ($candidate !== null) {
                    $candidates[] = $candidate;
                }
            }
        }

        return $candidates;
    }

    /**
     * The faults of the candidates whose file no handler reaches.
     *
     * @param  list<array{path: string, fault: string}>  $candidates
     * @param  array<string, list<string>>  $reach  the handlers that reach each file, by path from the root
     * @return list<string>
     */
    public static function outsideReach(array $candidates, array $reach): array
    {
        $outside = array_filter($candidates, fn (array $candidate) => ! isset($reach[$candidate['path']]));

        return array_values(array_column($outside, 'fault'));
    }

    public function message(): string
    {
        return 'Call a raising transition only inside a unit: a command handler or a transaction listener.';
    }

    /**
     * @param  TransitionCall  $call
     * @return array{path: string, fault: string}|null
     */
    private function candidateOf(string $relative, array $call): array|null
    {
        $transition = TransitionCallScan::transitionOf($call, $this->transitions);

        if ($transition === null || $this->isInsideUnit($call['type'])) {
            return null;
        }

        $caller = $this->callerOf($relative);

        return [
            'path' => $relative,
            'fault' => "{$relative}:{$call['line']} {$call['site']} calls {$transition}, which raises a fact, from "
                ."{$caller}; call it from a command handler or a transaction listener",
        ];
    }

    /**
     * Whether the class is a model or a transaction listener.
     */
    private function isInsideUnit(string $type): bool
    {
        $isLoadable = ParsedFile::isLoadable($type);
        $isModel = $isLoadable && ParsedFile::reflectionOf($type)->isSubclassOf(Model::class);
        $isTransactionListener = $isLoadable
            && ParsedFile::reflectionOf($type)->hasAttribute($this->transactionListenerAttribute);

        return $isModel || $isTransactionListener;
    }

    /**
     * What the caller is when no unit holds it.
     */
    private function callerOf(string $path): string
    {
        return match (true) {
            str_contains($path, '/Listeners/') => 'a public listener',
            str_contains($path, '/Jobs/') => 'a queued job',
            str_contains($path, '/Console/') => 'a console command',
            str_contains($path, '/Http/') => 'a controller',
            default => 'code no command handler reaches',
        };
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('every migrated transition is called only inside a unit', ['tests/Fixtures/RaiseCallers'], []), new FixtureCase('a public listener and a console command calling a transition fail', ['tests/Fixtures/RaiseCallers'], [['path' => 'tests/Fixtures/RaiseCallers/Console/ShipCommand.php', 'fault' => 'tests/Fixtures/RaiseCallers/Console/ShipCommand.php:19 ShipCommand::handle calls Shipment::ship, which raises a fact, from a console command; call it from a command handler or a transaction listener'], ['path' => 'tests/Fixtures/RaiseCallers/Handlers/ShipHandler.php', 'fault' => 'tests/Fixtures/RaiseCallers/Handlers/ShipHandler.php:16 ShipHandler::handle calls Shipment::ship, which raises a fact, from code no command handler reaches; call it from a command handler or a transaction listener'], ['path' => 'tests/Fixtures/RaiseCallers/Listeners/ShipCertified.php', 'fault' => 'tests/Fixtures/RaiseCallers/Listeners/ShipCertified.php:19 ShipCertified::handle calls Shipment::ship, which raises a fact, from a public listener; call it from a command handler or a transaction listener']], judge: new RaiseCallerValidator(['Shipment::ship'], 'Tests\Fixtures\RaiseCallers\Attributes\InCommandTransaction'))];
            }
        };
    }
}
