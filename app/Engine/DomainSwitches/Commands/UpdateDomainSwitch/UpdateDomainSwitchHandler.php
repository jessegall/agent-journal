<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\UpdateDomainSwitch;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RunningWorkReader;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\CreateDomainSwitch;
use App\Engine\DomainSwitches\Dto\SwitchedDomain;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\Models\DomainSwitch;
use Generator;

#[Handles(UpdateDomainSwitchCommand::class)]
final readonly class UpdateDomainSwitchHandler extends CommandHandler
{
    public function __construct(
        private DomainRegistry $domains,
        private RunningWorkReader $work,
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
        $switched = $this->switchedDomainOf($domain);
        $created = CreateDomainSwitch::from(['domain' => $domain::class]);
        $existing = DomainSwitch::query()->forDomain($domain::class)->option();
        $switch = $existing->getOrCall(static fn (): DomainSwitch => DomainSwitch::create($created));

        $switch->updateWith($switched, $data);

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

        $affected = [
            $domain,
            ...$this->domains->dependantsOf($domain),
        ];

        return SwitchedDomain::from([
            'label' => $domain->title(),
            'isCore' => $domain instanceof CoreDomain,
            'required' => $required,
            'runningWork' => $this->work->linesOf($affected),
        ]);
    }
}
