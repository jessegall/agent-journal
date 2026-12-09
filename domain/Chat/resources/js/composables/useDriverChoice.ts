import { computed, ref, watch } from "vue";
import { useAppContext } from "@shared/appContext";

/**
 * A driver choice as a form keeps it: the driver (the driver family), the signed-in account with the sign-in revision
 * seen, and the model.
 */
export type DriverChoice = {
    family: string;
    accountId: string | null;
    accountRevision: number | null;
    model: string;
};

/**
 * The account, driver and model choices for an agent: every account (only a signed-in one can be picked), the drivers
 * that run on the chosen one, the account's own unless another is chosen, and that driver's models. It starts from the
 * given choice, such as the one the agent runs on now.
 */
export function useDriverChoice(start: () => Partial<DriverChoice>) {
    const { drivers, startAccounts } = useAppContext();
    const accountId = ref<string | null>(start().accountId ?? null);
    const driverKey = ref<string | null>(start().family ?? null);
    const model = ref<string | null>(start().model ?? null);

    const accounts = computed(() =>
        startAccounts.value.flatMap((each) => each.accounts.map((account) => ({ ...account, driver: each.driver }))),
    );
    const signedIn = computed(() => accounts.value.filter((choice) => choice.unavailableReason === null));
    const account = computed(() => signedIn.value.find((choice) => choice.id === accountId.value));
    // The drivers that run on the chosen account's logins: its own driver, and any kept driver beside it.
    const driverOptions = computed(() =>
        drivers.value
            .filter((look) => look.accountsDriver === account.value?.driver)
            .map((look) => ({ value: look.family, label: look.label })),
    );
    const family = computed(() => {
        const fits = driverOptions.value.some((option) => option.value === driverKey.value);

        return fits ? driverKey.value : (account.value?.driver ?? start().family ?? null);
    });
    const driverLabel = computed(() => labelOf(family.value) ?? "this driver");
    const defaultModel = computed(
        () => startAccounts.value.find((each) => each.driver === account.value?.driver)?.defaultModel ?? null,
    );
    const modelOptions = computed(() =>
        (drivers.value.find((look) => look.family === family.value)?.models ?? []).map((choice) => ({
            value: choice,
            label: choice === defaultModel.value ? `${choice} (default)` : choice,
        })),
    );
    const accountOptions = computed(() =>
        accounts.value.map((choice) => ({
            value: choice.id,
            label: accountLabelOf(choice.label, choice.driver, choice.unavailableReason !== null),
            disabled: choice.unavailableReason !== null,
        })),
    );
    // A choice is whole once one of the signed-in accounts and a model of its driver are chosen.
    const choice = computed<DriverChoice | null>(() => {
        const selectedAccount = account.value;

        if (selectedAccount === undefined) return null;
        if (model.value === null) return null;

        return {
            family: family.value ?? selectedAccount.driver,
            accountId: selectedAccount.id,
            accountRevision: selectedAccount.signInRevision,
            model: model.value,
        };
    });

    function labelOf(driver: string | null): string | undefined {
        return drivers.value.find((look) => look.family === driver)?.label;
    }

    function accountLabelOf(label: string, driver: string, needsSignIn: boolean): string {
        const named = `${label} · ${labelOf(driver) ?? driver}`;

        return needsSignIn ? `${named} · needs sign-in` : named;
    }

    // With no account given, the current driver's default account is chosen, else the first signed-in one.
    if (account.value === undefined) {
        const ofCurrent = signedIn.value.filter((option) => option.driver === start().family);
        accountId.value =
            (ofCurrent.find((option) => option.isDefault) ?? ofCurrent[0] ?? signedIn.value[0])?.id ?? null;
    }

    // An account of another driver keeps the model only when that driver has it, else takes the default model.
    watch(
        family,
        () => {
            const models = modelOptions.value.map((option) => option.value);
            model.value = model.value !== null && models.includes(model.value) ? model.value : defaultModel.value;
        },
        { immediate: true },
    );

    return {
        family,
        driverKey,
        driverOptions,
        accountId,
        model,
        driverLabel,
        accountOptions,
        modelOptions,
        signedIn,
        choice,
    };
}

export type DriverChoiceState = ReturnType<typeof useDriverChoice>;
