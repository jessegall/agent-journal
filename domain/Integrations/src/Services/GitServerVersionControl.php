<?php

declare(strict_types=1);

namespace Domain\Integrations\Services;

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
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\GitServerAnswer;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Enums\RepositoryRights;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\GitServerClient;
use Domain\Integrations\Support\IntegrationSecretReader;
use Override;
use SensitiveParameter;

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

    public function __construct(private GitServerClient $server, private IntegrationSecretReader $credentials) {}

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
            new SignInFieldData(
                self::REPOSITORY,
                __('integrations.git_server.repository'),
                note: new Some(__('integrations.git_server.repository_note')),
            ),
            new SignInFieldData(self::USERNAME, __('integrations.git_server.username')),
            new SignInFieldData(
                self::PASSWORD,
                __('integrations.git_server.key'),
                SignInFieldType::Key,
                new Some(__('integrations.git_server.key_note')),
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        $address = self::addressIn($answers->valueOf(self::REPOSITORY));
        $login = new GitLogin($answers->valueOf(self::USERNAME), $answers->keyOf(self::PASSWORD));

        $answer = $this->answerFor($address, $login);

        throw_if($answer->is(GitServerAnswer::LoginRefused), self::refusedAt(self::PASSWORD, 'login'));
        throw_if($answer->is(GitServerAnswer::NotFound), self::refusedAt(self::REPOSITORY, 'not_found'));

        return new SignIn($login->password, new SignInDetails(new Some($login->username), new Some($address->host)));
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

        if ($this->server->answerFor($address, GitService::ReceivePack, $login)->is(GitServerAnswer::Open)) {
            return new Some(RepositoryRights::Write);
        }

        if ($this->server->answerFor($address, GitService::UploadPack, $login)->is(GitServerAnswer::Open)) {
            return new Some(RepositoryRights::Read);
        }

        return new None();
    }

    /**
     * What the server says of the repository to the login; refused at the address when the server cannot be asked.
     */
    private function answerFor(RepositoryAddress $address, #[SensitiveParameter] GitLogin $login): GitServerAnswer
    {
        try {
            return $this->server->answerFor($address, GitService::UploadPack, $login);
        } catch (PublicAddressRefused) {
            throw self::refusedAt(self::REPOSITORY, 'home_network');
        } catch (IntegrationAccountRefused $refused) {
            throw SignInRefused::at(self::REPOSITORY, $refused->getMessage());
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
     */
    private static function refusedAt(string $field, string $reason): SignInRefused
    {
        return SignInRefused::at($field, __("integrations.git_server.refused.{$reason}"));
    }
}
