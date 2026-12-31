<?php

declare(strict_types=1);

namespace Domain\Integrations\Services;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\Integrations\Contracts\VersionControl;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\GitServerReply;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\GitRightsReader;
use Domain\Integrations\Support\GitServerClient;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\ServiceSwitchReader;
use Override;
use SensitiveParameter;
use Throwable;

/**
 * Any Git server on the internet that takes a user name and a key over HTTPS.
 */
final readonly class GitServerVersionControl implements OutsideService, VersionControl
{
    public const string KEY = 'git';

    private const string REPOSITORY = 'repository';

    private const string USERNAME = 'username';

    private const string PASSWORD = 'key';

    /**
     * An address with a name and no folder before it.
     */
    private const string NAME_ALONE = '#^https://[^/]+/[^/]+/?$#Di';

    public function __construct(
        private GitServerClient $server,
        private GitRightsReader $rights,
        private IntegrationSecretReader $credentials,
        private ServiceSwitchReader $switches,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return __('integrations.git_server.name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signInFields(): array
    {
        return [
            SignInFieldData::from([
                'name' => self::REPOSITORY,
                'label' => __('integrations.git_server.repository'),
                'note' => __('integrations.git_server.repository_note'),
            ]),
            SignInFieldData::from([
                'name' => self::USERNAME,
                'label' => __('integrations.git_server.username'),
            ]),
            SignInFieldData::from([
                'name' => self::PASSWORD,
                'label' => __('integrations.git_server.key'),
                'type' => SignInFieldType::Key,
                'note' => __('integrations.git_server.key_note'),
            ]),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $typed): SignIn
    {
        foreach ($this->switches->refusalFor(self::KEY) as $refusal) {
            throw SignInRefused::at(self::REPOSITORY, $refusal->getMessage());
        }

        $address = self::addressIn($typed->valueOf(self::REPOSITORY));
        $login = new GitLogin($typed->valueOf(self::USERNAME), $typed->keyOf(self::PASSWORD));

        $reply = $this->replyFor($address, $login);

        throw_if($reply->is(GitServerReply::LoginRefused), self::refusedAt(self::PASSWORD, 'login'));
        throw_if($reply->is(GitServerReply::NotFound), self::refusedAt(self::REPOSITORY, 'not_found'));

        $details = SignInDetails::from([
            'username' => $login->username,
            'server' => $address->host,
        ]);

        return new SignIn($login->password, $details);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginWith(KeyPermit $permit, #[SensitiveParameter] string $key): GitLogin
    {
        return new GitLogin($permit->username->getOrThrow(IntegrationAccountRefused::unavailable()), $key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rightsOf(KeyPermit $permit, RepositoryAddress $address): Option
    {
        $login = $this->loginWith($permit, $this->credentials->open($permit, $address->host));

        return $this->rights->rightsOf($address, $login);
    }

    /**
     * What the server says of the repository to the login; refused at the address when the server cannot be reached.
     */
    private function replyFor(RepositoryAddress $address, #[SensitiveParameter] GitLogin $login): GitServerReply
    {
        try {
            return $this->server->replyFor($address, GitService::UploadPack, $login);
        } catch (PublicAddressRefused $private) {
            throw self::refusedAt(self::REPOSITORY, 'home_network', new Some($private));
        } catch (IntegrationAccountRefused $refused) {
            throw SignInRefused::at(self::REPOSITORY, $refused->getMessage(), new Some($refused));
        }
    }

    /**
     * The address someone filled in; refused with what is wrong with it.
     */
    private static function addressIn(string $text): RepositoryAddress
    {
        $isNameAlone = preg_match(self::NAME_ALONE, trim($text)) === 1;
        $reason = $isNameAlone ? 'needs_folder' : 'no_address';
        $address = RepositoryAddress::read($text)->getOrThrow(self::refusedAt(self::REPOSITORY, $reason));

        throw_if($address->isAtGithub(), self::refusedAt(self::REPOSITORY, 'github'));

        return $address;
    }

    /**
     * What is wrong at the field.
     *
     * @param  string  $field
     * @param  string  $reason
     * @param  Option<Throwable>  $cause
     * @return SignInRefused
     */
    private static function refusedAt(string $field, string $reason, Option $cause = new None()): SignInRefused
    {
        return SignInRefused::at($field, __("integrations.git_server.refused.{$reason}"), $cause);
    }
}
