import { computed, ref, watch } from "vue";
import { useAppContext } from "@library/appContext";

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
 * The driver, account and model choices for an agent: the drivers the journal has, the accounts of the chosen driver
 * (only a signed-in one can be picked) and that driver's models. It starts from the given choice, such as the one the
 * agent runs on now.
 */
export function useDriverChoice(start: () => Partial<DriverChoice>) {
    const { drivers, startAccounts } = useAppContext();
    const family = ref<string | null>(start().family ?? drivers.value[0]?.family ?? null);
    const accountId = ref<string | null>(start().accountId ?? null);
    const model = ref<string | null>(start().model ?? null);

    const driverOptions = computed(() => drivers.value.map((look) => ({ value: look.family, label: look.label })));
    const driverLabel = computed(
        () => driverOptions.value.find((option) => option.value === family.value)?.label ?? "this driver",
    );
    const driverAccounts = computed(() => startAccounts.value.find((each) => each.driver === family.value));
    const accounts = computed(() => driverAccounts.value?.accounts ?? []);
    const defaultModel = computed(() => driverAccounts.value?.defaultModel ?? null);
    const modelOptions = computed(() =>
        (drivers.value.find((look) => look.family === family.value)?.models ?? []).map((choice) => ({
            value: choice,
            label: choice === defaultModel.value ? `${choice} (default)` : choice,
        })),
    );
    const accountOptions = computed(() =>
        accounts.value.map((choice) => ({
            value: choice.id,
            label: choice.unavailableReason === null ? choice.label : `${choice.label} · needs sign-in`,
            disabled: choice.unavailableReason !== null,
        })),
    );
    const signedIn = computed(() => accounts.value.filter((choice) => choice.unavailableReason === null));
    const account = computed(() => signedIn.value.find((choice) => choice.id === accountId.value));
    // A choice is whole once a driver, one of its signed-in accounts and a model are chosen.
    const choice = computed<DriverChoice | null>(() => {
        const chosenAccount = account.value;

        if (family.value === null) return null;
        if (chosenAccount === undefined) return null;
        if (model.value === null) return null;

        return {
            family: family.value,
            accountId: chosenAccount.id,
            accountRevision: chosenAccount.signInRevision,
            model: model.value,
        };
    });

    // A driver chosen keeps the account and model it can, else its default account and default model.
    watch(
        family,
        () => {
            const kept = signedIn.value.find((option) => option.id === accountId.value);
            accountId.value =
                (kept ?? signedIn.value.find((option) => option.isDefault) ?? signedIn.value[0])?.id ?? null;
            const models = modelOptions.value.map((option) => option.value);
            model.value = model.value !== null && models.includes(model.value) ? model.value : defaultModel.value;
        },
        { immediate: true },
    );

    return {
        family,
        accountId,
        model,
        driverOptions,
        driverLabel,
        accountOptions,
        modelOptions,
        signedIn,
        choice,
    };
}

export type DriverChoiceState = ReturnType<typeof useDriverChoice>;
