import { translate } from "@shared/translate";
import type { ProjectUsageDoubt, ProjectUsageRole } from "@generated/types/projects";

/** What a name does at a place. */
export const ROLE_WORDS: Record<ProjectUsageRole, string> = {
    definition: translate("code.frontend.usages.definition"),
    import: translate("code.frontend.usages.import"),
    new: translate("code.frontend.usages.new"),
    type: translate("code.frontend.usages.type"),
    extends: translate("code.frontend.usages.extends"),
    trait: translate("code.frontend.usages.trait"),
    attribute: translate("code.frontend.usages.attribute"),
    static_call: translate("code.frontend.usages.static_call"),
    call: translate("code.frontend.usages.call"),
    access: translate("code.frontend.usages.access"),
    named: translate("code.frontend.usages.named"),
};

/** Why it is not sure that a place means the name asked for. */
export const DOUBT_WORDS: Record<ProjectUsageDoubt, string> = {
    ambiguous_import: translate("code.frontend.usages.ambiguous_import"),
    declared_type: translate("code.frontend.usages.declared_type"),
    unknown_receiver: translate("code.frontend.usages.unknown_receiver"),
    no_namespace: translate("code.frontend.usages.no_namespace"),
    unresolved_import: translate("code.frontend.usages.unresolved_import"),
};
