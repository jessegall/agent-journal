<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Agents\Enums\ExecutionModeType;
use App\Agents\Enums\ModelTier;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Dtos\ProfileConfiguration;
use Domain\Profiles\Dtos\ProfileSettingsAmendment;
use Domain\Profiles\Dtos\ProposedPolicyOverride;
use Domain\Profiles\Dtos\ProposedProfileFieldSet;
use Domain\Profiles\Dtos\ProposedStopCondition;
use Domain\Profiles\Exceptions\ProfileProposalRefused;
use Spatie\LaravelData\Exceptions\CannotCastEnum;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;
use ValueError;

/**
 * The validated, typed form of a proposed profile configuration such as config/journal.php (profiles): its revision, the
 * project's override of every profile, and each profile. It is not live authority until an owner activates it, and no
 * untyped value passes beyond it.
 *
 * @deprecated
 */
final readonly class ProfileProposal
{
    /**
     * Feature fields of later work; a proposal naming one is refused as unsupported.
     */
    private const array UNSUPPORTED_FIELDS = [
        'script',
        'commands',
    ];

    /**
     * @param  list<ProposedProfile>  $profiles
     */
    public function __construct(
        public int $revision,
        public PolicyOverride $projectOverride,
        public array $profiles,
        public ProfileSettingsAmendment|null $settings = null,
    ) {}

    public static function amendSettings(ProfileSettingsAmendment $amendment): self
    {
        return new self(1, PolicyOverride::none(), [], $amendment);
    }

    /**
     * Reads a serialized proposal and refuses unknown fields.
     *
     * @param  array<string, mixed>  $configuration
     *
     * @throws ProfileProposalRefused
     */
    public static function fromConfiguration(array $configuration): self
    {
        try {
            $written = ProfileConfiguration::from($configuration);

            $profileKeys = array_keys($written->profiles);
            $keys = array_map(strval(...), $profileKeys);
            $profiles = array_map(fn (string $key) => self::profile($key, $written->profiles[$key]), $keys);

            return new self($written->revision, $written->projectOverride(), $profiles);
        } catch (TypeError|ValueError|CannotCreateData|CannotCastEnum $failure) {
            throw ProfileProposalRefused::unreadable($failure);
        }
    }

    /**
     * The tier a profile names, or the most capable one when it names none; a number that is no tier refuses the
     * proposal.
     *
     * @throws ProfileProposalRefused
     */
    private static function tier(string $key, int|null $tier): ModelTier
    {
        if ($tier === null) {
            return ModelTier::Inventive;
        }

        return ModelTier::tryFrom($tier) ?? throw ProfileProposalRefused::unknownTier($key, $tier);
    }

    /**
     * @param  array<string, mixed>  $profile
     *
     * @throws ProfileProposalRefused
     */
    private static function profile(string $key, array $profile): ProposedProfile
    {
        foreach (self::UNSUPPORTED_FIELDS as $field) {
            if (self::hasProfileField($field, $profile)) {
                throw ProfileProposalRefused::unsupportedField($key, $field);
            }
        }

        $fields = ProposedProfileFieldSet::from($profile);
        $profileKey = StartProfileKey::fromString($key);

        $label = $fields->label ?? $key;
        $tier = self::tier($key, $fields->tier);
        $container = self::container($fields);
        $override = ProposedPolicyOverride::from($profile)->toPolicyOverride();

        $stopConditions = array_map(
            fn (ProposedStopCondition $condition) => $condition->condition,
            $fields->stopConditions,
        );

        return new ProposedProfile(
            $profileKey,
            $label,
            $fields->instructions,
            $tier,
            $fields->preferredDriver,
            $container,
            $override,
            $stopConditions,
            $fields->description,
            $fields->canDispatchSubagents,
            $fields->canDispatchNativeSubagents,
        );
    }

    /**
     * Where a proposal asks a profile to run: required means a required container, host the protected host.
     *
     * @throws ValueError
     */
    private static function executionMode(string $container): ExecutionModeType
    {
        return match ($container) {
            'required' => ExecutionModeType::RequiredContainer,
            'host' => ExecutionModeType::ProtectedHost,
            default => ExecutionModeType::from($container),
        };
    }

    private static function container(ProposedProfileFieldSet $fields): ExecutionModeType|null
    {
        if ($fields->container === null) {
            return null;
        }

        return self::executionMode($fields->container);
    }

    /** @param  array<array-key, mixed>  $profile */
    private static function hasProfileField(string $field, array $profile): bool
    {
        return array_key_exists($field, $profile);
    }
}
