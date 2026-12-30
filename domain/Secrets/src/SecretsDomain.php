<?php

declare(strict_types=1);

namespace Domain\Secrets;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use App\Events\ActorLeft;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Secrets\Chat\InsertSecret;
use Domain\Secrets\Commands\CreateSecret\CreateSecretCommand;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Commands\DeleteSecretsOfUser\DeleteSecretsOfUserCommand;
use Domain\Secrets\Commands\ReplaceSecret\ReplaceSecretCommand;
use Domain\Secrets\Data\SecretChoicesPropsData;
use Domain\Secrets\Http\Pages\SecretShowPage;
use Domain\Secrets\Http\Pages\SecretsIndexPage;
use Domain\Secrets\Instructions\SharedSecretsPlaceholder;
use Domain\Secrets\Listeners\DeleteSecretsOfDeletedUser;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\AgentCheckSecrets;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Support\SecretKeySource;
use Domain\Secrets\Support\SecretTokenReader;
use Override;

/**
 * The Secrets domain: the keys and passwords a user keeps under a name, sealed in the credentials container.
 */
#[Registers(
    models: ['secret' => Secret::class],
    commands: [
        CreateSecretCommand::class,
        ReplaceSecretCommand::class,
        DeleteSecretCommand::class,
        DeleteSecretsOfUserCommand::class,
    ],
    pages: [SecretsIndexPage::class, SecretShowPage::class],
    extensions: [
        InsertSecret::class,
        ProfileSecretGrant::class,
        AgentCheckSecrets::class,
        SecretTokenReader::class,
        SecretKeySource::class,
        SharedSecretsPlaceholder::class,
    ],
)]
final readonly class SecretsDomain implements Domain, SharedPropsProvider
{
    #[Override]
    public function title(): string
    {
        return __('secrets.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('secrets.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class],
            optional: [AutomationDomain::class, ChatDomain::class, ProfilesDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [ActorLeft::class => [DeleteSecretsOfDeletedUser::class]];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'secrets.index',
                __('secrets.navigation.label'),
                Icon::Lock,
                section: NavigationSection::Main,
                position: 60,
                words: [__('secrets.navigation.words')],
            ),
        );
    }

    #[Override]
    public function sharedProps(): array
    {
        return [SecretChoicesPropsData::class];
    }
}
