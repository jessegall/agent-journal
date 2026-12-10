<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Http\Requests\ProfileRequest;

/**
 * The profile the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class ProfileReaderResolver implements PageResolver
{
    private const string PROGRAM_LABEL = 'Program';

    private const string MODEL_LABEL = 'Model';

    public function __construct(private ProfileRequest $request) {}

    /**
     * The profile's reader.
     */
    public function resolve(): RecordReaderData
    {
        $profile = $this->request->profile();

        return RecordReaderData::titled("Profile {$profile->number}")
            ->withSubtitle($profile->name)
            ->withField(self::PROGRAM_LABEL, $profile->program)
            ->withField(self::MODEL_LABEL, $profile->model)
            ->withBody($profile->brief);
    }
}
