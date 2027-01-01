import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, toRef, watch } from "vue";
import { forgetStored, keepStored, keepStoredJson, readStored, readStoredJson } from "@shared/browserStorage";
import { forgetFiles, keepFiles, readFiles } from "@shared/fileStorage";
import { useOwnFiles } from "@shared/ownFiles";
import { randomName } from "@shared/randomName";
import type {
    AgentAccountChoiceData,
    ChatFolderData,
    ChatMachineData,
    NewAgentChoiceData,
    NewChatFormData,
    NewChatProjectsData,
} from "@generated/types/chat";

/** What a new chat can start with: its form, with the accounts, projects and machines to choose from. */
export type NewChatForm = NewChatFormData &
    NewChatProjectsData & {
        readonly accounts: AgentAccountChoiceData[];
        readonly machineAccounts: AgentAccountChoiceData[];
        readonly choices: NewAgentChoiceData[];
        readonly machines: ChatMachineData[];
    };
import { ownKey } from "../ownKeys";
import { under } from "./useDraft";

const DRAFT_KEY = "new-chat-message";
const FILES_NAME = "new-chat-files";
const REQUEST_KEY = "new-chat-request";

/** Puts words in the box of a new chat, under what was written there already, without sending them. */
export function offerNewChatDraft(words: string): void {
    keepStored("session", DRAFT_KEY, under(readStored("session", DRAFT_KEY) ?? "", words));
}

/** What was sent last, and the key it was sent under. */
interface SentRequest {
    key: string;
    content: string;
}

/**
 * What a new chat starts with: its message and files, which are there again after a reload until they are sent, and what
 * the chat runs on. A chat on a machine of yours has accounts of its own to choose from.
 */
export function useNewChat(form: () => NewChatForm, isOnOwnMachine: () => boolean = () => false) {
    const { start, name } = form();

    const values = useForm({
        body: readStored("session", DRAFT_KEY) ?? "",
        files: [] as File[],
        label: name ?? "",
        account: start.account ?? "",
        model: start.model ?? "",
        effort: start.effort ?? "",
        choices: Object.fromEntries(form().choices.map((choice) => [choice.key, choice.start ?? ""])),
        project: start.project ?? "",
        machine: "",
        folder: "",
        isRepositoryOpened: true,
        requestKey: "",
    });

    const wantedEffort = ref(values.effort);
    const isAwaitingProject = ref(false);

    const accounts = computed(() =>
        isOnOwnMachine() || values.machine !== "" ? form().machineAccounts : form().accounts,
    );
    const account = computed(() => accounts.value.find((choice) => choice.id === values.account));
    const project = computed(() => form().projects.find((choice) => choice.option.value === values.project));
    const repository = computed(() => form().repositories.find((offer) => offer.project === values.project));
    const refusal = computed(() => Object.values(values.errors)[0]);

    watch(
        () => values.body,
        (body) => keepStored("session", DRAFT_KEY, body),
    );
    watch(
        () => values.files,
        (files) => void keepFiles(ownKey(FILES_NAME), files),
    );
    useOwnFiles(toRef(values, "files"));
    void takeKeptFiles();
    watch(() => form().projects.map((choice) => choice.option.value), takeNewProject);
    watch(accounts, takeAccount);
    watch(project, chooseOfferedFolder, { immediate: true });
    watch(
        () => values.project,
        () => {
            values.machine = "";
        },
    );
    watch(() => values.machine, openForMachine);
    watch(() => values.isRepositoryOpened, leaveMachine);
    watch(() => repository.value?.project, openOfferedRepository, { immediate: true });

    for (const [key, value] of Object.entries(values.choices)) takeWhatItBrings(key, value);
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

    function chooseOption(key: string, value: string): void {
        values.choices[key] = value;
        takeWhatItBrings(key, value);
    }

    /** An option can bring its own model and effort, on an account of its driver. */
    function takeWhatItBrings(key: string, value: string): void {
        const choice = form().choices.find((candidate) => candidate.key === key);
        const option = choice?.options.find((candidate) => candidate.value === value);

        if (!option?.driver || !option.model) return;

        const isFitting = account.value?.driver === option.driver;
        const fitting = isFitting
            ? account.value
            : accounts.value.find((candidate) => candidate.driver === option.driver);

        if (!fitting) return;

        wantedEffort.value = option.effort ?? "";
        chooseModel(fitting.id, option.model);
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

    /**
     * When the chosen account is no longer offered, the one of its program is taken, and else the first with what the
     * chosen options bring.
     */
    function takeAccount(_now?: AgentAccountChoiceData[], before: AgentAccountChoiceData[] = []): void {
        const driver = before.find((choice) => choice.id === values.account)?.driver;
        const same = accounts.value.find((choice) => choice.driver === driver);
        const first = accounts.value[0];

        if (account.value) return;

        if (same) {
            chooseModel(same.id, values.model);
        } else if (first) {
            wantedEffort.value = first.defaultEffort;
            chooseModel(first.id, first.models[0].key);

            for (const [key, value] of Object.entries(values.choices)) takeWhatItBrings(key, value);
        }
    }

    function chooseOfferedFolder(): void {
        const offered = (project.value?.folders ?? []).filter((folder) => !folder.isUnavailable);
        const isStillOffered = offered.some((folder) => folder.value === values.folder);

        if (!isStillOffered) values.folder = offered[0]?.value ?? "";
    }

    /** Each project starts with the repository opened or closed as it is offered. */
    function openOfferedRepository(): void {
        values.isRepositoryOpened = repository.value?.isOpened ?? true;
    }

    /** An agent on another machine works in a copy of the project, so it needs the repository. */
    function openForMachine(machine: string): void {
        if (machine) values.isRepositoryOpened = true;
    }

    function leaveMachine(isOpened: boolean): void {
        if (!isOpened) values.machine = "";
    }

    /** The key of what stands in the form: the one it was sent under before, so a lost answer never makes a second chat. */
    function keyOfRequest(folder: string): string {
        const files = values.files.map((file) => [file.name, file.size, file.lastModified]);
        const content = JSON.stringify({ ...values.data(), files, linkedFolder: folder, requestKey: "" });
        const sent = readStoredJson("session", REQUEST_KEY, (decoded) => decoded as SentRequest | null);

        if (sent?.content === content) return sent.key;

        const key = randomName();

        keepStoredJson("session", REQUEST_KEY, { key, content });

        return key;
    }

    /** Sends the message; with a folder of your own machine it works there, in the project of that folder. */
    function send(folder?: ChatFolderData): void {
        values.requestKey = keyOfRequest(folder?.id ?? "");
        values
            .transform((data) =>
                folder
                    ? {
                          ...data,
                          linkedFolder: folder.id,
                          project: folder.project,
                          folder: "",
                          machine: "",
                          isRepositoryOpened: true,
                      }
                    : data,
            )
            .post(form().sendHref, { onSuccess: forgetMessage, onError: forgetRequest });
    }

    async function takeKeptFiles(): Promise<void> {
        const kept = await readFiles(ownKey(FILES_NAME));

        if (kept.length > 0) values.files = [...kept, ...values.files];
    }

    function forgetMessage(): void {
        forgetStored("session", DRAFT_KEY);
        forgetRequest();
        void forgetFiles(ownKey(FILES_NAME));
    }

    /** Only a request without an answer is sent again under its key. */
    function forgetRequest(): void {
        forgetStored("session", REQUEST_KEY);
    }

    return {
        values,
        accounts,
        account,
        project,
        repository,
        refusal,
        isAwaitingProject,
        chooseModel,
        chooseEffort,
        chooseOption,
        chooseProject,
        send,
    };
}
