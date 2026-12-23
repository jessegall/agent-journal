import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { forgetStored, keepStored, readStored } from "@shared/browserStorage";
import type { NewChatFormData } from "@generated/types/chat";

const DRAFT_KEY = "new-chat-message";

/**
 * What a new chat starts with: its message, which stays in this tab until it is sent, and what the chat runs on.
 */
export function useNewChat(form: () => NewChatFormData) {
    const { start, name } = form();

    const values = useForm({
        body: readStored("session", DRAFT_KEY) ?? "",
        files: [] as File[],
        label: name ?? "",
        account: start.account ?? "",
        model: start.model ?? "",
        effort: start.effort ?? "",
        profile: start.profile ?? "",
        image: "",
        project: start.project ?? "",
        folder: "",
    });

    const wantedEffort = ref(values.effort);
    const isAwaitingProject = ref(false);

    const account = computed(() => form().accounts.find((choice) => choice.id === values.account));
    const project = computed(() => form().projects.find((choice) => choice.option.value === values.project));
    const refusal = computed(() => Object.values(values.errors)[0]);

    watch(
        () => values.body,
        (body) => keepStored("session", DRAFT_KEY, body),
    );
    watch(() => form().projects.map((choice) => choice.option.value), takeNewProject);
    watch(() => form().accounts, takeAccount);
    watch(project, chooseOfferedFolder, { immediate: true });

    if (start.profile) chooseProfile(start.profile);
    onBeforeUnmount(() => values.cancel());

    function chooseModel(chosenAccount: string, model: string): void {
        values.account = chosenAccount;
        values.model = model;
        fitEffort();
    }

    function chooseEffort(effort: string): void {
        wantedEffort.value = effort;
        values.effort = effort;
    }

    /** The wanted effort when the account has it, else its highest; the wanted one comes back with an account that has it. */
    function fitEffort(): void {
        const efforts = account.value?.efforts ?? [];
        const isOffered = efforts.some((effort) => effort.key === wantedEffort.value);

        values.effort = isOffered ? wantedEffort.value : (efforts.at(-1)?.key ?? "");
    }

    /** A profile brings its own model and effort, on an account of its driver. */
    function chooseProfile(value: string): void {
        values.profile = value;

        const profile = form().profiles.find((choice) => choice.value === value);

        if (!profile) return;

        const isFitting = account.value?.driver === profile.driver;
        const fitting = isFitting ? account.value : form().accounts.find((choice) => choice.driver === profile.driver);

        if (!fitting) return;

        wantedEffort.value = profile.effort;
        chooseModel(fitting.id, profile.model);
    }

    function chooseProject(value: string): void {
        values.project = value;
        isAwaitingProject.value = false;
    }

    /** The project that came since you began to add one is the one you meant. */
    function takeNewProject(now: string[], before: string[]): void {
        const added = now.find((value) => !before.includes(value));

        if (isAwaitingProject.value && added) chooseProject(added);
    }

    /** The first account, or the one just signed in, is taken when none was chosen. */
    function takeAccount(): void {
        const first = form().accounts[0];

        if (!account.value && first) {
            wantedEffort.value = first.defaultEffort;
            chooseModel(first.id, first.models[0].key);
        }
    }

    function chooseOfferedFolder(): void {
        const offered = (project.value?.folders ?? []).filter((folder) => !folder.isUnavailable);
        const isStillOffered = offered.some((folder) => folder.value === values.folder);

        if (!isStillOffered) values.folder = offered[0]?.value ?? "";
    }

    function send(): void {
        values.post(form().sendHref, { onSuccess: () => forgetStored("session", DRAFT_KEY) });
    }

    return {
        values,
        project,
        refusal,
        isAwaitingProject,
        chooseModel,
        chooseEffort,
        chooseProfile,
        chooseProject,
        send,
    };
}
