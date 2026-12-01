import { useAppContext } from "@library/appContext";
import type { EligibleAccountData } from "@library/sessionStarts";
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
 * Choosing what a new chat starts on: one choice per signed-in account, which sets the driver, then the model and the
 * effort. On the machine every driver is a choice of its own, signed in with the machine's own login and no account.
 * It opens on the defaults (the account new agents start on, with its model and effort) unless a draft is given; the
 * start itself is the caller's.
 */
export function useStartDriverChoice(draft: () => Partial<NewChatChoice> | null, isOnMachine: () => boolean) {
    const { drivers: looks, startAccounts } = useAppContext();
    const family = ref<string | null>(null);
    const accountId = ref<string | null>(null);
    const model = ref<string | null>(null);
    const effort = ref<string | null>(null);

    // Each driver family in the catalogue's order, with its look and the accounts the app context names for it.
    const allDrivers = computed<StartDriver[]>(() =>
        looks.value.map((look) => {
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
    const chosen = computed(() => startable.value.find((driver) => driver.family === family.value));
    const chosenDriver = computed(() => allDrivers.value.find((driver) => driver.family === family.value));
    const chosenAccount = computed(() => accounts.value.find((entry) => entry.account.id === accountId.value));
    const defaultAccount = computed(
        () => accounts.value.find((entry) => entry.account.isStartDefault) ?? accounts.value[0],
    );

    function modelOf(entry: StartAccount): string {
        return entry.driver.models.includes(entry.account.startModel)
            ? entry.account.startModel
            : entry.driver.defaultModel;
    }

    function effortOf(entry: StartAccount): string {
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

    /** Chooses the account, its driver, and the model and effort that account starts new agents with. */
    function chooseAccount(entry: StartAccount): void {
        family.value = entry.driver.family;
        accountId.value = entry.account.id;
        model.value = modelOf(entry);
        effort.value = effortOf(entry);
    }

    /** Chooses a driver to run on the machine's own login: no account, the driver's default model and effort. */
    function chooseDriver(driver: StartDriver): void {
        family.value = driver.family;
        accountId.value = null;
        model.value = driver.defaultModel;
        effort.value = driver.defaultEffort;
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
        model.value = kept?.model !== undefined && entry.driver.models.includes(kept.model) ? kept.model : model.value;
        effort.value =
            kept?.effort !== undefined && entry.driver.efforts.includes(kept.effort) ? kept.effort : effort.value;
    }

    /**
     * The whole choice, once a signed-in account, a model and an effort are chosen.
     */
    function choice(): NewChatChoice | null {
        if (isOnMachine()) {
            return machineChoice();
        }

        const entry = chosenAccount.value;

        if (entry === undefined || model.value === null || effort.value === null) {
            return null;
        }

        return {
            family: entry.driver.family,
            accountId: entry.account.id,
            accountRevision: entry.account.signInRevision,
            model: model.value,
            effort: effort.value,
        };
    }

    /** The choice on the machine: a driver with its model and effort, and no account. */
    function machineChoice(): NewChatChoice | null {
        const driver = chosenDriver.value;

        if (driver === undefined || model.value === null || effort.value === null) {
            return null;
        }

        return { family: driver.family, accountId: null, accountRevision: null, model: model.value, effort: effort.value };
    }

    preselect();

    return {
        allDrivers,
        startable,
        notSignedIn,
        accounts,
        chosen,
        chosenAccount,
        chosenDriver,
        accountId,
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
