import type { RenameAccountMenuActionData } from "@generated/types/agents";
import { menuCapability, type Execution } from "@shared/menuActions";

/** What the card of an account lends to its menu: turning its name into a field. */
export type AccountCardControls = {
    rename: () => void;
};

/** The capability a mounted card of an account lends to its menu. */
export const accountCard = menuCapability<AccountCardControls>("account card");

/** The controls of the card the menu is bound to. */
function controlsOf(context: Execution): AccountCardControls {
    return context.binding.require(accountCard);
}

export default {
    "agents.rename-account": {
        execute: (action: RenameAccountMenuActionData, context: Execution) => controlsOf(context).rename(),
    },
};
