<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Connections\ServerOrigin;
use App\Projects\Commands\RedeemProjectInvitation\RedeemProjectInvitationCommand;
use App\Projects\Values\BindingFolder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A relay's redemption of an install line, accepted over TLS only: the invitation code, the credential its host will sign
 * with and the folder it connects.
 */
final class RedeemProjectInvitationRequest extends FormRequest
{
    /**
     * Only over https, or plain http while the journal runs locally for a test on this machine or network.
     */
    public function authorize(ServerOrigin $origin): bool
    {
        return $origin->takes($this);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'invitationCode' => [
                'required',
                'string',
                'max:128',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'installationSecret' => [
                'required',
                'string',
                'min:16',
                'max:128',
            ],
            'hostCredential' => [
                'required',
                'string',
                'min:32',
                'max:256',
            ],
            'rootId' => [
                'required',
                'string',
                'max:128',
            ],
            'canonicalRoot' => [
                'required',
                'string',
                'max:4096',
                'starts_with:/',
            ],
            'rootIdentity' => [
                'nullable',
                'string',
                'max:64',
                'regex:/^[0-9]+:[0-9]+:[0-9]+$/',
            ],
            'projectLabel' => [
                'required',
                'string',
                'max:200',
            ],
            'machineLabel' => [
                'required',
                'string',
                'max:200',
            ],
        ];
    }

    public function command(): RedeemProjectInvitationCommand
    {
        return new RedeemProjectInvitationCommand(
            $this->string('invitationCode')->toString(),
            $this->string('hostCredential')->toString(),
            $this->string('projectLabel')->toString(),
            new BindingFolder(
                $this->string('rootId')->toString(),
                $this->string('canonicalRoot')->toString(),
                $this->string('machineLabel')->toString(),
                $this->string('installationSecret')->toString(),
                $this->filled('rootIdentity') ? $this->string('rootIdentity')->toString() : null,
            ),
        );
    }
}
