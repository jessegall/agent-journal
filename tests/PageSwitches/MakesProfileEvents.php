<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\AllowAddressRequest\AllowAddressRequestCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DenyAddressRequest\DenyAddressRequestCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\SwitchProfileInstruction\SwitchProfileInstructionCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\SwitchProfileInstructionData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\AddressRequest;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Generator;

/**
 * Makes what happens to a profile and to the addresses it is asked to open happen.
 */
trait MakesProfileEvents
{
    /**
     * A profile whose every setting is changed, which gets an agent and is copied.
     *
     * @return Generator<int, string>
     */
    private function profileEvents(PageEvent $event): Generator
    {
        $profileId = $event->idOf('profile')->getOrCall(fn (): string => $this->profile()->id);

        yield 'a profile is made';

        yield from $this->changedProfile($profileId, ['name' => 'Another worker'], 'gets another name');
        yield from $this->changedProfile($profileId, ['brief' => 'Read the code first.'], 'gets another brief');
        yield from $this->changedProfile($profileId, ['description' => 'Reads only.'], 'gets a description');
        yield from $this->changedProfile($profileId, ['model' => 'opus', 'effort' => 'high'], 'gets another model');
        yield from $this->changedProfile($profileId, [
            'access' => ['canStartNativeAgents' => true, 'canStartAgents' => true, 'onlyReads' => true],
        ], 'gets other permissions');
        yield from $this->changedProfile($profileId, [
            'requirements' => [['name' => 'Node', 'command' => 'node --version']],
        ], 'gets a requirement');

        $skillId = $this->dispatch(new CreateSkillCommand(CreateSkillData::new('Deploys', 'Before a deploy.', 'Go.')))->id;

        yield from $this->changedProfile($profileId, ['skillIds' => [$skillId]], 'gets a skill');

        $image = $this->createImage('Image of the profile');

        yield from $this->changedProfile($profileId, ['toolkitImageId' => $image->id], 'gets an image');

        $switch = SwitchProfileInstructionData::from(['instructionKey' => 'access', 'isGiven' => false]);

        $this->dispatch(new SwitchProfileInstructionCommand($profileId, $switch));

        yield 'a profile leaves out an instruction';

        $agent = $this->agentOn($this->codexAccount("Profiled {$this->made}"));

        $this->dispatch(new AddProfileAgentCommand($profileId, $agent->actorId));

        yield 'a profile gets an agent';

        $copy = $this->dispatch(new DuplicateProfileCommand($profileId));

        yield 'a profile is copied';

        $this->dispatch(new DeleteProfileCommand($copy->id));

        yield 'another profile is deleted';
    }

    /**
     * Changes one part of the profile.
     *
     * @param  array<string, mixed>  $values
     * @return Generator<int, string>
     */
    private function changedProfile(string $profileId, array $values, string $happening): Generator
    {
        $this->dispatch(new UpdateProfileCommand($profileId, UpdateProfileData::validateAndCreate($values)));

        yield "a profile {$happening}";
    }

    /**
     * An agent that asks to open an address for its profile, which is allowed and then denied for another.
     *
     * @return Generator<int, string>
     */
    private function addressRequestEvents(PageEvent $event): Generator
    {
        $profileId = $event->idOf('profile')->getOrCall(fn (): string => $this->profile()->id);
        $agent = $this->agentOn($this->codexAccount("Requester {$this->made}"));
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);

        $this->dispatch(new AddProfileAgentCommand($profileId, $agent->actorId));

        foreach (['203.0.113.7' => true, '203.0.113.8' => false] as $address => $isAllowed) {
            $data = UpdateProfileData::validateAndCreate([
                'access' => ['addresses' => [['address' => $address, 'port' => 22]]],
            ]);

            $this->asActor($actor, fn () => $this->dispatch(
                new UpdateProfileCommand($profileId, $data, new Some('Read the logs.')),
            ));

            yield 'an agent asks for an address';

            $requestId = AddressRequest::query()->orderByDesc('id')->value('id');
            $decision = $isAllowed
                ? new AllowAddressRequestCommand($requestId)
                : new DenyAddressRequestCommand($requestId);

            $this->dispatch($decision);

            yield $isAllowed ? 'an address is opened' : 'an address is refused';
        }
    }
}
