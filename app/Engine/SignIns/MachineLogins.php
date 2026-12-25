<?php

declare(strict_types=1);

namespace App\Engine\SignIns;

use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Contracts\PastedKeyService;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\MachineLogin;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Enums\SignInFieldType;
use Illuminate\Contracts\View\Factory;
use Illuminate\Filesystem\Filesystem;
use SensitiveParameter;

/**
 * Makes the script behind the line that takes a sign-in over on the machine it is on. It is the same for every service,
 * with the part of the service in it.
 */
final readonly class MachineLogins
{
    private const string VIEW = 'resources/views/sign-in-line.blade.php';

    /**
     * What the parts of the services share.
     */
    private const string SHARED_PART = 'resources/sign-ins/config-folder.sh';

    public function __construct(
        private Factory $views,
        private Filesystem $files,
    ) {}

    /**
     * The script that asks first, and then sends the sign-in with its one-time code.
     */
    public function scriptFor(MachineLogin $login): string
    {
        $service = ['service' => $login->serviceName];

        $data = [
            'address' => $login->address,
            'code' => $login->code,
            'number' => $login->number,
            'nameQuestion' => __('core.sign_in.line.use_account', $service),
            'keyQuestion' => __('core.sign_in.line.use_key', $service),
            'nothingFound' => $login->service->nothingFound(),
            'noTerminal' => __('core.sign_in.line.no_terminal'),
            'notTaken' => __('core.sign_in.line.not_taken', $service),
            'parts' => [
                $this->files->get(base_path(self::SHARED_PART)),
                $this->files->get($login->service->script()),
            ],
        ];

        return $this->views->file(base_path(self::VIEW), $data)->render();
    }

    /**
     * What the script sent, as answers of the form in which someone pastes the key of the service.
     *
     * @param  OutsideService  $service
     * @param  string  $key
     * @param  array<string, string>  $details  whose the key is and at which server, by the name of the field
     * @return SignInAnswers
     */
    public function answersFrom(OutsideService $service, #[SensitiveParameter] string $key, array $details): SignInAnswers
    {
        $form = $service instanceof PastedKeyService ? $service->pastedKeyFields() : $service->signInFields();

        $keyFields = array_filter($form, static fn (SignInFieldData $field): bool => (
            $field->type->is(SignInFieldType::Key)
        ));

        return new SignInAnswers([...$details, ...array_fill_keys(array_column($keyFields, 'name'), $key)]);
    }
}
