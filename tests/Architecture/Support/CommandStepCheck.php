<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * Finds code that makes by hand a change a command already makes. A command whose handler runs exactly one model
 * transition owns that transition; any other handler, listener or state that runs it is a finding naming the command
 * to yield instead, the way a composite yields its steps.
 *
 * @phpstan-import-type TransitionCall from TransitionCallScan
 *
 * @phpstan-type TransitionUse array{file: string, line: int, type: string, site: string, transition: string}
 */
final readonly class CommandStepCheck
{
    /**
     * @param  list<string>  $transitions  each transition as Class::method
     */
    public function __construct(private string $projectRoot, private array $transitions) {}

    /**
     * Each hand-made step in the folders, as its file, line, caller and the command that owns it.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public function findingsIn(array $folders): array
    {
        $uses = $this->transitionUsesIn($folders);
        $owners = self::ownersOf($uses);
        $findings = [];

        foreach ($uses as $use) {
            $transition = $use['transition'];
            $callerCommand = self::commandOf($use['type']);
            $others = array_values(array_diff($owners[$transition] ?? [], [$callerCommand]));

            if ($others === [] || self::isModel($use['type'])) {
                continue;
            }

            $commands = implode(' or ', $others);
            $findings[] = "{$use['file']}:{$use['line']} {$use['site']} calls {$transition}, which {$commands} makes: yield it";
        }

        sort($findings);

        return array_values(array_unique($findings));
    }

    /**
     * Every call in the folders that runs a listed transition.
     *
     * @param  list<string>  $folders
     * @return list<TransitionUse>
     */
    private function transitionUsesIn(array $folders): array
    {
        $byFile = ScanCache::findingsByFile(new TransitionCallScan($this->transitions), DomainFileReader::in($folders));
        $uses = [];

        foreach ($byFile as $path => $calls) {
            $relative = substr($path, strlen($this->projectRoot) + 1);

            foreach ($calls as $call) {
                $transition = TransitionCallScan::transitionOf($call, $this->transitions);

                if ($transition !== null) {
                    $uses[] = [
                        'file' => $relative,
                        'line' => $call['line'],
                        'type' => $call['type'],
                        'site' => $call['site'],
                        'transition' => $transition,
                    ];
                }
            }
        }

        return $uses;
    }

    /**
     * The commands that own each transition: those whose handler runs that one transition and no other, and whose name
     * names the record it changes, so a command that only takes a number on the way is no owner of numbering.
     *
     * @param  list<TransitionUse>  $uses
     * @return array<string, list<string>>
     */
    private static function ownersOf(array $uses): array
    {
        $byHandler = [];

        foreach ($uses as $use) {
            if (self::isHandler($use['type'])) {
                $byHandler[$use['type']][$use['transition']] = true;
            }
        }

        $owners = [];

        foreach ($byHandler as $handler => $transitions) {
            $command = self::commandOf($handler);

            $transition = (string) array_key_first($transitions);

            if (count($transitions) === 1 && $command !== null && self::namesRecordOf($command, $transition)) {
                $owners[$transition][] = $command;
            }
        }

        return $owners;
    }

    /**
     * Whether the command's name holds the last word of the changed model's name: OpenObservedTurn for SessionTurn.
     */
    private static function namesRecordOf(string $command, string $transition): bool
    {
        $model = explode('::', $transition)[0];
        $words = preg_split('/(?=[A-Z])/', $model, -1, PREG_SPLIT_NO_EMPTY) ?: [$model];
        $commandWords = preg_split('/(?=[A-Z])/', $command, -1, PREG_SPLIT_NO_EMPTY) ?: [$command];

        return in_array(end($words), $commandWords, true);
    }

    /**
     * @phpstan-assert-if-true class-string $type
     */
    private static function isHandler(string $type): bool
    {
        return Reflector::exists($type) && Reflector::of($type)->implements(CommandHandler::class);
    }

    private static function isModel(string $type): bool
    {
        return Reflector::exists($type) && Reflector::of($type)->isSubclassOf(Model::class);
    }

    /**
     * The short name of the command a handler's handle() takes, without its Command ending; none for another class.
     */
    private static function commandOf(string $type): string|null
    {
        if (! self::isHandler($type) || ! Reflector::of($type)->hasMethod('handle')) {
            return null;
        }

        $parameters = Reflector::of($type)->method('handle')->parameters();
        $command = Option::fromArraysValue($parameters, 0)->flatMap(self::typeOf(...));

        if ($command->isEmpty()) {
            return null;
        }

        $shortName = class_basename($command->get()->name());

        return str_ends_with($shortName, 'Command') ? substr($shortName, 0, -7) : $shortName;
    }

    /**
     * @return Option<DeclaredType>
     */
    private static function typeOf(ReflectedParameter $parameter): Option
    {
        return $parameter->type();
    }
}
