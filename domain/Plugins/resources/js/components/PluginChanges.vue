<script setup lang="ts">
import { computed } from "vue";
import Chip from "@components/display/Chip.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { PluginChangeData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * What an update changes, part by part: what comes with a plus, what goes with a minus, and a word where it needs a
 * second look.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    changes: readonly PluginChangeData[];
}>();

// ----------[ Computed ]----------

const lines = computed(() =>
    props.changes.map(({ label, warning, added, removed }) => ({
        label,
        warning,
        items: [
            ...added.map((name) => ({ name, sign: "+", tone: "text-tone-good" })),
            ...removed.map((name) => ({ name, sign: "\u2212", tone: "text-danger" })),
        ],
    })),
);

const count = computed(() => lines.value.filter(({ items }) => items.length > 0).length);
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_changes.title')" :count="count">
        <dl class="m-0 divide-y divide-line text-field">
            <template v-for="line in lines" :key="line.label">
                <div class="flex min-h-12 flex-wrap items-center gap-x-3 gap-y-1.5 py-2.5" data-plugin-change>
                    <dt class="w-32 flex-none text-small text-text-3">{{ line.label }}</dt>
                    <dd class="m-0 flex min-w-32 flex-1 flex-wrap gap-1.5">
                        <template v-for="item in line.items" :key="`${item.sign}${item.name}`">
                            <Chip variant="filled">
                                <span class="mr-1 font-semibold" :class="item.tone">{{ item.sign }}</span>
                                <span class="wrap-anywhere">{{ item.name }}</span>
                            </Chip>
                        </template>
                        <template v-if="line.items.length === 0">
                            <span class="text-small text-text-3">
                                {{ translate("plugins.frontend.plugin_changes.none") }}
                            </span>
                        </template>
                    </dd>
                    <template v-if="line.warning">
                        <dd class="m-0"><StateBadge :label="line.warning" tone="warn" /></dd>
                    </template>
                </div>
            </template>
        </dl>
    </PluginSection>
</template>
