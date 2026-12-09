import { useAppContext } from "@shared/appContext";
import type { EligibleAccountData } from "@shared/sessionStarts";
import { computed, ref } from "vue";
import type { NewChatChoice } from "../newChatChoice";

/**
 * One driver a chat may start on: its family and words, the signed-in accounts it may run on, the default account
 * first, its default model and the models and efforts a start may choose.
 */
export type StartDriver = {
    family: string;
    label: string;
    accounts: EligibleAccountData[];
    defaultModel: string;
    models: string[];
    efforts: string[];
    defaultEffort: string;
};

/** One signed-in account a chat may start on, with the driver it runs. */
export type StartAccount = {
    driver: StartDriver;
    account: EligibleAccountData;
};

/**
 * Choosing what a new chat starts on: a signed-in account, the driver that runs on it, then the model and effort. It
 * opens on the defaults unless a draft is given; the start itself is the caller's.
 */
export function useStartDriverChoice(
    draft: () => Partial<NewChatChoice> | null,
    profileDefaults: (driver: string) => { model: string | null; effort: string | null } | undefined = () => undefined,
) {
    const { drivers: choices, startAccounts } = useAppContext();
    const family = ref<string | null>(null);
    const accountId = ref<string | null>(null);
    const model = ref<string | null>(null);
    const effort = ref<string | null>(null);

    // Each driver that holds accounts of its own, in the catalogue's order, with its look and the accounts the app
    // context names for it.
    const allDrivers = computed<StartDriver[]>(() =>
        choices.value.filter((look) => look.accountsDriver === look.family).map((look) => {
            const read = startAccounts.value.find((each) => each.driver === look.family);
            const signedIn = (read?.accounts ?? []).filter((account) => account.unavailableReason === null);

            return {
                family: look.family,
                label: look.label,
                accounts: [
                    ...signedIn.filter((account) => account.isDefault),
                    ...signedIn.filter((account) => !account.isDefault),
                ],
                defaultModel: read?.defaultModel ?? look.models[0] ?? "default",
                models: look.models,
                efforts: look.efforts,
                defaultEffort: look.defaultEffort,
            };
        }),
    );
    const startable = computed(() => allDrivers.value.filter((driver) => driver.accounts.length > 0));
    const notSignedIn = computed(() => allDrivers.value.filter((driver) => driver.accounts.length === 0));
    const accounts = computed<StartAccount[]>(() =>
        startable.value.flatMap((driver) => driver.accounts.map((account) => ({ driver, account }))),
    );
    const selectedAccount = computed(() => accounts.value.find((entry) => entry.account.id === accountId.value));
    const accountsDriver = computed(() => selectedAccount.value?.driver.family);
    const selected = computed(() => startable.value.find((driver) => driver.family === accountsDriver.value));
    const selectedDriver = computed(() => allDrivers.value.find((driver) => driver.family === accountsDriver.value));
    // The drivers that run on the chosen account's logins: its own driver, and any kept driver beside it.
    const driverOptions = computed(() =>
        choices.value
            .filter((look) => look.accountsDriver === accountsDriver.value)
            .map((look) => ({ value: look.family, label: look.label })),
    );
    const defaultAccount = computed(
        () => accounts.value.find((entry) => entry.account.isStartDefault) ?? accounts.value[0],
    );

    function modelOf(entry: StartAccount): string {
        const profile = profileDefaults(entry.driver.family)?.model;
        if (profile !== undefined && profile !== null) return profile;

        return entry.driver.models.includes(entry.account.startModel)
            ? entry.account.startModel
            : entry.driver.defaultModel;
    }

    function effortOf(entry: StartAccount): string {
        const profile = profileDefaults(entry.driver.family)?.effort;
        if (profile !== undefined && profile !== null) return profile;

        return entry.driver.efforts.includes(entry.account.startEffort)
            ? entry.account.startEffort
            : entry.driver.defaultEffort;
    }

    const isDefault = computed(() => {
        const standard = defaultAccount.value;

        return (
            standard !== undefined &&
            accountId.value === standard.account.id &&
            model.value === modelOf(standard) &&
            effort.value === effortOf(standard)
        );
    });

    /** Chooses another driver that runs on the chosen account. */
    function chooseDriver(key: string): void {
        if (driverOptions.value.some((option) => option.value === key)) {
            family.value = key;
        }
    }

    /** Chooses the account, its driver, and the model and effort that account starts new agents with. */
    function chooseAccount(entry: StartAccount): void {
        family.value = entry.driver.family;
        accountId.value = entry.account.id;
        model.value = modelOf(entry);
        effort.value = effortOf(entry);
    }


    function useDefaults(): void {
        if (defaultAccount.value !== undefined) {
            chooseAccount(defaultAccount.value);
        }
    }

    function preselect(): void {
        const kept = draft();
        const entry = accounts.value.find((each) => each.account.id === kept?.accountId);

        if (entry === undefined) {
            useDefaults();

            return;
        }

        chooseAccount(entry);
        chooseDriver(kept?.family ?? entry.driver.family);
        model.value = kept?.model !== undefined && entry.driver.models.includes(kept.model) ? kept.model : model.value;
        effort.value =
            kept?.effort !== undefined && entry.driver.efforts.includes(kept.effort) ? kept.effort : effort.value;
    }

    /**
     * The whole choice, once a signed-in account, a model and an effort are chosen.
     */
    function choice(): NewChatChoice | null {
        const entry = selectedAccount.value;

        if (entry === undefined || model.value === null || effort.value === null) {
            return null;
        }

        return {
            family: family.value ?? entry.driver.family,
            accountId: entry.account.id,
            accountRevision: entry.account.signInRevision,
            model: model.value,
            effort: effort.value,
        };
    }


    preselect();

    return {
        allDrivers,
        startable,
        notSignedIn,
        accounts,
        chosen: selected,
        selectedAccount: selectedAccount,
        selectedDriver: selectedDriver,
        accountId,
        family,
        driverOptions,
        model,
        effort,
        isDefault,
        chooseAccount,
        chooseDriver,
        useDefaults,
        choice,
    };
}

export type StartDriverChoice = ReturnType<typeof useStartDriverChoice>;
