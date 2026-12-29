<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Mcp\ProfileSchema;
use Domain\Profiles\Models\Profile;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('profiles_update')]
#[RequiresSkill('profiles')]
#[Policy(Profile::class, Authorize::Update)]
#[Description('profiles.mcp.tools.update.description')]
final class UpdateProfileTool extends CommandTool
{
    protected string $command = UpdateProfileCommand::class;

    public function __construct(
        private readonly PresentProviders $providers,
        private readonly RecordTypeRegistry $types,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()
                ->description(__('profiles.mcp.tools.update.profile.description'))
                ->required(),
            'name' => $schema->string()->description(__('profiles.mcp.tools.update.name.description')),
            'description' => $schema->string()->description(__('profiles.mcp.schema.description')),
            ...ProfileSchema::start($schema, $this->providers->named()),
            'choices' => ProfileSchema::choices($schema, $this->providers->named()),
            'brief' => $schema->string()->description(__('profiles.mcp.tools.update.brief.description')),
            'toolkitImageId' => ProfileSchema::image($schema),
            'access' => ProfileSchema::access($schema),
            'reason' => ProfileSchema::reason($schema),
            'requirements' => ProfileSchema::requirements($schema),
            'skillIds' => $schema->array()->items($schema->string())->description(__('profiles.mcp.schema.skills')),
        ];
    }

    /**
     * The command with the access that was sent put over what the profile has, so what is left out of it stays.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $sent = $request->array('access');

        if ($sent !== []) {
            $request->merge(['access' => [...$this->accessOf($request), ...$sent]]);
        }

        return parent::commandFor($request);
    }

    /**
     * {@inheritDoc}
     *
     * A call that only requests addresses is for each agent that works by the profile.
     */
    #[Override]
    protected function policiesFor(Command $command): iterable
    {
        if (! $command instanceof UpdateProfileCommand) {
            return parent::policiesFor($command);
        }

        $isRequest = Profile::findById($command->profileId)
            ->filter(static fn (Profile $profile): bool => $command->data->changesOnlyAddressesOf($profile->access))
            ->isDefined();

        if ($isRequest) {
            return [new Policy(Profile::class, Authorize::Use)];
        }

        return parent::policiesFor($command);
    }

    /**
     * What the profile allows now; nothing for a profile that does not exist, which the command refuses.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    private function accessOf(Request $request): array
    {
        $profileId = $this->types->idOf(Profile::class, $request->string('profile')->toString());

        return Profile::findById($profileId)
            ->map(static fn (Profile $profile): array => $profile->access->toArray())
            ->getOrElse([]);
    }
}
