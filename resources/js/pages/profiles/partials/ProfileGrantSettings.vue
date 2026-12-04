<script setup lang="ts">
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import Toggle from "@components/form/Toggle.vue";
import Icon from "@components/icon/Icon.vue";
import type { PolicyGrant } from "@generated/types/core";
import { fillText } from "@shared/fillText";
import { computed } from "vue";

const props = defineProps<{
    choices: readonly PolicyGrant[];
    active: readonly PolicyGrant[];
    texts: Record<string, string>;
    editing: boolean;
    locked: boolean;
}>();
const grants = defineModel<PolicyGrant[]>({ required: true });
const policies = computed(() => Object.entries(Object.groupBy(props.choices, (grant) => grant.policy)));

function includes(grants: readonly PolicyGrant[], choice: PolicyGrant): boolean {
    return grants.some((grant) => grant.policy === choice.policy && grant.access === choice.access);
}

function change(choice: PolicyGrant, enabled: boolean): void {
    if (enabled) {
        grants.value = [...grants.value, choice];
        return;
    }

    grants.value = grants.value.filter((grant) => !includes([grant], choice));
}
</script>

<template>
    <section>
        <header class="mb-1 flex items-baseline justify-between gap-2">
            <h3 class="text-body font-medium">{{ texts.grants }}</h3>
            <span class="text-small text-text-3">{{ fillText(texts.grantCount, { enabled: grants.length, total: choices.length }) }}</span>
        </header>
        <SettingGroup :label="texts.grants">
            <SettingRow v-for="[policy, options] in policies" :key="policy" :title="policy">
                <div class="flex flex-wrap justify-end gap-x-4 gap-y-2">
                    <div v-for="grant in options" :key="grant.access" class="flex items-center gap-1.5 text-small"
                        :class="editing && includes(grants, grant) !== includes(active, grant) ? 'text-tone-warn' : 'text-text-2'">
                        <span>{{ grant.access }}</span>
                        <Icon v-if="locked" name="lock" :size="12" :aria-label="texts.fromBase" />
                        <Toggle :label="`${policy} · ${grant.access}`" :model-value="includes(grants, grant)" :disabled="!editing || locked"
                            @update:model-value="change(grant, $event)" />
                    </div>
                </div>
            </SettingRow>
        </SettingGroup>
        <p class="text-small text-text-3">{{ texts.grantsHint }}</p>
    </section>
</template>
