import { useAppContext } from "@kit/appContext";
import type { EligibleAccountData } from "@kit/sessionStarts";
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

/**
 * Choosing what a chat starts on, shared by the start picker of an ended chat and the New chat dialog: the signed-in
 * drivers from the app context, the account, model and effort, preselected from the choice given (the chat's last run
 * or the user's last new chat); the start itself is the caller's.
 */
export function useStartDriverChoice(preferred: () => Partial<NewChatChoice> | null) {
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
  const chosen = computed(() => startable.value.find((driver) => driver.family === family.value));
  const isPreferred = computed(() => preferred()?.family !== undefined && preferred()?.family === family.value);

  function chooseDriver(driver: StartDriver, start: Partial<NewChatChoice> = {}): void {
    const account = driver.accounts.find((each) => each.id === start.accountId) ?? driver.accounts[0];
    family.value = driver.family;
    accountId.value = account?.id ?? null;
    model.value = start.model !== undefined && driver.models.includes(start.model) ? start.model : driver.defaultModel;
    effort.value =
      start.effort !== undefined && driver.efforts.includes(start.effort) ? start.effort : driver.defaultEffort;
  }

  function preselect(): void {
    const kept = preferred();
    const first = startable.value.find((driver) => driver.family === kept?.family) ?? startable.value[0];

    if (first !== undefined) {
      chooseDriver(first, kept ?? {});
    }
  }

  /**
   * The whole choice, once a driver, a signed-in account, a model and an effort are chosen.
   */
  function choice(): NewChatChoice | null {
    const driver = chosen.value;
    const account = driver?.accounts.find((each) => each.id === accountId.value);

    if (driver === undefined || account === undefined || model.value === null || effort.value === null) {
      return null;
    }

    return {
      family: driver.family,
      accountId: account.id,
      accountRevision: account.signInRevision,
      model: model.value,
      effort: effort.value,
    };
  }

  preselect();

  return { startable, notSignedIn, chosen, accountId, model, effort, isPreferred, chooseDriver, choice };
}

export type StartDriverChoice = ReturnType<typeof useStartDriverChoice>;
