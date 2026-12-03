import type { StateTone } from "@components/feedback/StateBadge.vue";
import type { RuleStatus } from "@generated/types/rules";

/**
 * How a rule's state reads and the tone of its badge: a proposal waits, an active rule holds, the rest are over.
 */
export const RULE_STATUS: Record<RuleStatus, { label: string; tone: StateTone }> = {
    proposed: { label: "Proposed", tone: "busy" },
    active: { label: "Active", tone: "good" },
    denied: { label: "Denied", tone: "quiet" },
    removed: { label: "Removed", tone: "quiet" },
};
