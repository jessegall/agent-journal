<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Enums;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Why an extension does not fit this journal.
 */
enum ExtensionRefusalType: string
{
    case BadPath = 'bad_path';
    case SameNameButCapitals = 'same_name_but_capitals';
    case BadPackageName = 'bad_package_name';
    case PackageTaken = 'package_taken';
    case OtherAddress = 'other_address';
    case NoDomain = 'no_domain';
    case DomainNameTaken = 'domain_name_taken';
    case NamespaceTaken = 'namespace_taken';
    case UnlistedDomain = 'unlisted_domain';
    case CircularDomains = 'circular_domains';
    case PrefixTaken = 'prefix_taken';
    case MigrationTaken = 'migration_taken';
    case RequirementRefused = 'requirement_refused';
    case PhpExtensionMissing = 'php_extension_missing';
    case DomainMissing = 'domain_missing';
    case ClassesMissing = 'classes_missing';
    case ReplacesScreens = 'replaces_screens';
    case ChangesColors = 'changes_colors';
    case ForeignFile = 'foreign_file';
    case OlderThanData = 'older_than_data';
    case UnsentGroup = 'unsent_group';

    /**
     * The reason in words, with the name it is about when it has one.
     *
     * @param  Option<string>  $about
     * @return string
     */
    public function words(Option $about = new None()): string
    {
        $values = $about->map(static fn (string $name): array => ['name' => $name])->getOrElse([]);

        return __("core.engine.extensions.refused.{$this->value}", $values);
    }
}
