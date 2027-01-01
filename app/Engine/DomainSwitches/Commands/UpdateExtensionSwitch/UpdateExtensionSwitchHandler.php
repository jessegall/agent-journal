<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\UpdateExtensionSwitch;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RunningWorkReader;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\CreateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\SwitchedDomain;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\Models\DomainSwitch;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Sharing\SharedTypeCloser;
use Generator;

#[Handles(UpdateExtensionSwitchCommand::class)]
final readonly class UpdateExtensionSwitchHandler extends CommandHandler
{
    public function __construct(
        private DomainRegistry $domains,
        private ExtensionList $extensions,
        private RunningWorkReader $work,
        private SharedTypeCloser $shared,
    ) {}

    /**
     * Switches all domains of the extension together, creating each switch at its first change; the workers reload once,
     * after the commit.
     *
     * @param  UpdateDomainSwitchData  $data
     * @param  Extension  $extension
     * @return Generator<int, ReloadServer, mixed, Extension>
     */
    public function handle(
        UpdateDomainSwitchData $data,
        Extension $extension,
    ): Generator {
        $label = $extension->title->getOrElse($extension->package);
        $domains = $this->domains->domainsOf($this->extensions->domainsOfPackage($extension->package));

        throw_if($domains === [], DomainSwitchRefused::unknown($label));

        $classes = array_map(get_class(...), $domains);
        $switched = $this->switchedExtensionOf($label, $domains);
        $switches = DomainSwitch::query()->forDomains($classes)->get()->keyBy('domain');

        foreach ($classes as $class) {
            $created = new CreateDomainSwitchData($class);
            $switch = $switches->get($class) ?? DomainSwitch::create($created);

            $switch->updateWith($switched, $data);
        }

        if (! $data->isOn) {
            $this->shared->close([...$domains, ...$this->domains->dependantsOfAll($domains)]);
        }

        yield new ReloadServer();

        return $extension;
    }

    /**
     * The extension as its switches read it: its name, the other domains it needs, and the work its domains and those
     * that go off with them run now.
     *
     * @param  string  $label
     * @param  non-empty-list<Domain>  $domains
     * @return SwitchedDomain
     */
    private function switchedExtensionOf(string $label, array $domains): SwitchedDomain
    {
        $required = array_map(get_class(...), $this->domains->requirementsOfAll($domains));
        $affected = [...$domains, ...$this->domains->dependantsOfAll($domains)];
        $runningWork = $this->work->linesOf(array_map(get_class(...), $affected));

        return new SwitchedDomain($label, false, $required, $runningWork);
    }
}
