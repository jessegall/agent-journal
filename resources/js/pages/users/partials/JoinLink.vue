<script setup lang="ts">
import { computed, onMounted, useTemplateRef } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/**
 * The link someone joins with, in sight and one press away from the clipboard.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    href: string;
    name: string;
    takesFocus?: boolean;
}>();

// ----------[ State ]----------

const row = useTemplateRef<HTMLElement>("row");

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const label = computed(() =>
    outcome.value === "copied" ? translate("core.frontend.users.copied") : translate("core.frontend.users.copy_link"),
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.takesFocus) row.value?.querySelector("button")?.focus();
});

// ----------[ Methods ]----------

function selectAll(event: FocusEvent): void {
    (event.target as HTMLInputElement).select();
}
</script>

<template>
    <div ref="row" class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center" data-join-link>
        <Input
            :model-value="href"
            class="w-full min-w-0 font-mono text-small"
            readonly
            :aria-label="translate('core.frontend.users.join_link_of', { name })"
            @focus="selectAll"
        />
        <SecondaryButton class="min-w-24.5 flex-none justify-center" @click="copy(href)">
            <Icon :name="outcome === 'copied' ? 'tick' : 'copy'" :size="13" />
            {{ label }}
        </SecondaryButton>
    </div>
</template>
