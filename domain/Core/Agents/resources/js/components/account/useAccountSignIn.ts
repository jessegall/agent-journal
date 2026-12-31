import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { sign_in as signInPageRoute } from "@generated/routes/accounts";
import { cancel as cancelLoginRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialog, AddAccountDialogData } from "@generated/types/agents";
import { openSignInTab } from "./signInTab";

type AccountSignInOptions = {
    dialog: AddAccountDialogData;
    logins: AddAccountDialog["logins"];
};

type AccountLogin = AddAccountDialog["logins"][number];

/**
 * The sign-in of one account: with which provider, whether it still has to be chosen, and the sign-in on the server that
 * is followed. One for an account that is signed in to again starts at once, and one that is left is cancelled.
 */
export function useAccountSignIn(props: AccountSignInOptions) {
    const found = props.logins.find(isRunning);
    const step = ref<"choose" | "login">(props.dialog.isRenewal || found !== undefined ? "login" : "choose");
    const provider = ref<string | null>(found?.provider ?? props.dialog.providers[0]?.value ?? null);
    const followedLoginId = ref<string | null>(found?.id ?? null);
    const isCodeSent = ref(false);
    const isStarting = ref(false);
    const didNotStart = ref(false);
    const loginForm = useForm({ provider: provider.value, accountId: props.dialog.accountId });
    const cancelForm = useForm({});
    let signInTab: Window | null = null;

    const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));
    const login = computed(() => props.logins.find((candidate) => candidate.id === followedLoginId.value));
    const isConnected = computed(() => login.value?.status === "connected");
    const isUnstarted = computed(() => didNotStart.value && !isStarting.value);

    const isOver = computed(
        () => isUnstarted.value || login.value?.status === "failed" || login.value?.status === "cancelled",
    );

    watch(() => props.logins[0]?.id, follow);

    onMounted(() => {
        if (props.dialog.isRenewal && found === undefined) start();
    });

    onBeforeUnmount(() => {
        // A sign-in to an account again stays, so its card can go on with it.
        if (!props.dialog.isRenewal) cancelRunning();
    });

    function startWithChoice(): void {
        if (!provider.value) return;

        loginForm.provider = provider.value;
        step.value = "login";
        start();
    }

    function start(): void {
        const tab = chosen.value?.opensSignInPage ? openSignInTab(props.dialog.openingText) : null;

        isStarting.value = true;
        didNotStart.value = true;
        loginForm.post(props.dialog.loginUrl, {
            preserveScroll: true,
            onStart: () => expectNext(tab),
            onSuccess: () => (didNotStart.value = false),
            onNetworkError: () => (didNotStart.value = true),
            onFinish: () => (isStarting.value = false),
        });
    }

    function expectNext(tab: Window | null): void {
        signInTab = tab;
        followedLoginId.value = null;
    }

    function follow(id: string | undefined): void {
        if (!id || followedLoginId.value === id) return;

        if (step.value !== "login") return;

        followedLoginId.value = id;
        signInTab?.location.replace(signInPageRoute({ query: { login: id } }).url);
        signInTab = null;
    }

    function tryAgain(): void {
        if (isUnstarted.value) start();
        else chooseAgain();
    }

    function chooseAgain(): void {
        cancelRunning();
        didNotStart.value = false;
        isCodeSent.value = false;
        followedLoginId.value = null;
        step.value = props.dialog.isRenewal ? "login" : "choose";

        if (props.dialog.isRenewal) start();
    }

    function cancelRunning(): void {
        if (login.value === undefined || !isRunning(login.value)) return;

        cancelForm.post(cancelLoginRoute(login.value.id).url, { preserveState: true, preserveScroll: true });
    }

    return {
        step,
        provider,
        chosen,
        login,
        isCodeSent,
        isConnected,
        isUnstarted,
        isOver,
        startWithChoice,
        tryAgain,
        chooseAgain,
    };
}

function isRunning({ status }: AccountLogin): boolean {
    return status === "starting" || status === "waiting";
}
