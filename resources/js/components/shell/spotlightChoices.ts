import type { IconName } from "@components/icon/Icon.vue";
import type { DriverMarkData } from "@/generated/types/core";

/** One choice of a search filter: a chat, a person or an agent with its avatar, or a plain word. */
export type Choice = {
    key: string;
    name: string;
    note?: string | null;
    person?: string;
    mark?: DriverMarkData | null;
    icon?: IconName;
    isChosen: boolean;
};

export type ChoiceGroup = { title: string | null; choices: Choice[] };
