import { useForm } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";
import { computed, type ComputedRef } from "vue";
import type {
    NewProfileData,
    ProfileAccessData,
    ProfileAgentData,
} from "@generated/types/profiles";
import { provideProfileDraft, withoutField, type ProfileRefusals } from "./profileSaves";
import { useProfileWords } from "./profileWords";

/** Everything a new profile is made with. */
export type ProfileDraft = {
    name: string;
    description: string;
    brief: string;
    choices: { driver: string; model: string; effort: string }[];
    driver: string;
    model: string;
    effort: string;
    access: ProfileAccessData;
};

/**
 * A new profile while it is filled in, from what the page starts with: its parts change it, nothing is sent until it is
 * created, and a refusal stays with its field until that field changes.
 */
export function useProfileDraft(page: () => NewProfileData): {
    draft: ProfileDraft;
    agent: ComputedRef<ProfileAgentData>;
    refusals: ComputedRef<ProfileRefusals>;
    isCreating: ComputedRef<boolean>;
    settle: (field: string) => void;
    create: (onRefused: () => void) => void;
} {
    const word = useProfileWords();
    const start = page();
    const draft = useForm<ProfileDraft>({
        name: start.name,
        description: start.description,
        brief: start.brief,
        choices: [...start.choices],
        driver: start.agent.driver,
        model: start.agent.model,
        effort: start.agent.effort,
        access: start.access,
    });

    const refusals = computed(() => draft.errors as ProfileRefusals);
    const agent = computed(() => ({
        ...page().agent,
        driver: draft.driver,
        model: draft.model,
        effort: draft.effort,
        drivers: page().agent.drivers.map((driver) => ({
            ...driver,
            ...draft.choices.find((choice) => choice.driver === driver.value),
            value: driver.value,
        })),
    }));
    const isCreating = computed(() => draft.processing);

    provideProfileDraft(take, () => refusals.value);

    function take(field: string, change: RequestPayload): void {
        const { choices, ...other } = change as Partial<ProfileDraft>;

        Object.assign(draft, other);
        (choices ?? []).forEach(choose);

        if (field === "driver" || choices !== undefined) Object.assign(draft, preferredChoice());

        settle(field);
    }

    function choose(choice: ProfileDraft["choices"][number]): void {
        draft.choices = [...draft.choices.filter((other) => other.driver !== choice.driver), choice];
    }

    function preferredChoice(): Partial<ProfileDraft> {
        const preferred = agent.value.drivers.find((driver) => driver.value === draft.driver);

        return { model: preferred?.model, effort: preferred?.effort };
    }

    function settle(field: string): void {
        const kept = withoutField(refusals.value, field);

        draft.clearErrors();
        draft.setError(kept as typeof draft.errors);
    }

    function create(onRefused: () => void): void {
        if (draft.name.trim() === "") {
            draft.setError("name", word("new_profile.name_needed"));
            onRefused();

            return;
        }

        draft.post(page().createHref, { onError: onRefused });
    }

    return { draft, agent, refusals, isCreating, settle, create };
}
