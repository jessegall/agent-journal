<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One profile beside the list. Opening it changes nothing.
 */
final class ProfileShowPage extends ProfilesPageLayout
{
    private const string PROGRAM_LABEL = 'Program';

    private const string MODEL_LABEL = 'Model';

    protected function selectedKey(Request $request): string|null
    {
        return $this->profileId($request);
    }

    protected function reader(Request $request): Option
    {
        $profile = $this->profiles->findOrFail($this->profileId($request));
        $reader = RecordReaderData::from([
            'title' => "Profile {$profile->number}",
            'subtitle' => $profile->name,
            'fields' => [
                ReaderFieldData::from(['label' => self::PROGRAM_LABEL, 'value' => $profile->program]),
                ReaderFieldData::from(['label' => self::MODEL_LABEL, 'value' => $profile->model]),
            ],
            'body' => $profile->brief,
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The id of the profile in the address.
     */
    private function profileId(Request $request): string
    {
        return (string) $request->route('profile');
    }
}
