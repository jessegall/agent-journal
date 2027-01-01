<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\UpdateDomainSwitch;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RunningWorkReader;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\CreateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\SwitchedDomain;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\Models\DomainSwitch;
use App\Engine\Sharing\SharedTypeCloser;
use Generator;

#[Handles(UpdateDomainSwitchCommand::class)]
final readonly class UpdateDomainSwitchHandler extends CommandHandler
{
    public function __construct(
        private DomainRegistry $domains,
        private RunningWorkReader $work,
        private SharedTypeCloser $shared,
    ) {}

    /**
     * Switches the domain on or off, creating its switch at its first change; the workers reload after the commit.
     *
     * @param  UpdateDomainSwitchCommand  $command
     * @param  UpdateDomainSwitchData  $data
     * @return Generator<int, ReloadServer, mixed, DomainSwitch>
     */
    public function handle(UpdateDomainSwitchCommand $command, UpdateDomainSwitchData $data): Generator
    {
        $unknown = DomainSwitchRefused::unknown($command->domain);
        $domain = $this->domains->listedOf($command->domain)->getOrThrow($unknown);

        $isPart = DomainFolder::isOfExtension($domain::class);
        throw_if($isPart, DomainSwitchRefused::partOfExtension($domain->title()));

        $switched = $this->switchedDomainOf($domain);
        $created = new CreateDomainSwitchData($domain::class);
        $existing = DomainSwitch::query()->forDomain($domain::class)->option();
        $switch = $existing->getOrCall(static fn (): DomainSwitch => DomainSwitch::create($created));

        $switch->updateWith($switched, $data);

        if (! $data->isOn) {
            $this->shared->close([$domain, ...$this->domains->dependantsOf($domain)]);
        }

        yield new ReloadServer();

        return $switch;
    }

    /**
     * The domain as its switch reads it: its name, whether it is a core domain, the domains it requires, and the work
     * it and the domains that go off with it run now.
     */
    private function switchedDomainOf(Domain $domain): SwitchedDomain
    {
        $required = array_map(get_class(...), $this->domains->requirementsOf($domain));

        $affected = [$domain, ...$this->domains->dependantsOf($domain)];
        $label = $domain->title();
        $isCore = DomainFolder::isCore($domain);
        $runningWork = $this->work->linesOf(array_map(get_class(...), $affected));

        return new SwitchedDomain($label, $isCore, $required, $runningWork);
    }
}
