import { useForm } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";
import { computed, type ComputedRef } from "vue";
import { translate } from "@shared/translate";
import type {
    NewProfileData,
    ProfileAccessData,
    ProfileAgentData,
    ProfileImageData,
    ProfileRequirementData,
} from "@generated/types/profiles";
import { provideProfileDraft, withoutField, type ProfileRefusals } from "./profileSaves";

/** Everything a new profile is made with. */
export type ProfileDraft = {
    name: string;
    brief: string;
    driver: string;
    model: string;
    effort: string;
    toolkitImageId: string;
    access: ProfileAccessData;
    requirements: ProfileRequirementData[];
};

/**
 * A new profile while it is filled in, from what the page starts with: its parts change it, nothing is sent until it is
 * created, and a refusal stays with its field until that field changes.
 */
export function useProfileDraft(page: () => NewProfileData): {
    draft: ProfileDraft;
    agent: ComputedRef<ProfileAgentData>;
    image: ComputedRef<ProfileImageData>;
    refusals: ComputedRef<ProfileRefusals>;
    isCreating: ComputedRef<boolean>;
    settle: (field: string) => void;
    create: (onRefused: () => void) => void;
} {
    const start = page();
    const draft = useForm<ProfileDraft>({
        name: "",
        brief: "",
        driver: start.agent.driver,
        model: start.agent.model,
        effort: start.agent.effort,
        toolkitImageId: start.image.value,
        access: start.access,
        requirements: [],
    });

    const refusals = computed(() => draft.errors as ProfileRefusals);
    const agent = computed(() => ({
        ...page().agent,
        driver: draft.driver,
        model: draft.model,
        effort: draft.effort,
    }));
    const image = computed(() => ({ ...page().image, value: draft.toolkitImageId }));
    const isCreating = computed(() => draft.processing);

    provideProfileDraft(take, () => refusals.value);

    function take(field: string, change: RequestPayload): void {
        Object.assign(draft, change, field === "driver" ? driverStart(change as { driver: string }) : {});
        settle(field);
    }

    function driverStart({ driver }: { driver: string }): Partial<ProfileDraft> {
        const chosen = page().agent.drivers.find((candidate) => candidate.value === driver);

        return { model: chosen?.models[0]?.value, effort: chosen?.defaultEffort };
    }

    function settle(field: string): void {
        const kept = withoutField(refusals.value, field);

        draft.clearErrors();
        draft.setError(kept as typeof draft.errors);
    }

    function create(onRefused: () => void): void {
        if (draft.name.trim() === "") {
            draft.setError("name", translate("profiles.frontend.new_profile.name_needed"));
            onRefused();

            return;
        }

        draft.post(page().createHref, { onError: onRefused });
    }

    return { draft, agent, image, refusals, isCreating, settle, create };
}
