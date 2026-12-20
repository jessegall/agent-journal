<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * A list's way to a new record, as a plus named after it; an action with several ways opens a menu of them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    action: PageActionData;
}>();

const TRIGGER = "size-7 justify-center rounded-full text-text-3 hover:bg-hover hover:text-text aria-expanded:bg-sel";

// ----------[ Composables ]----------

const { linkOf, choose } = useHostedActions();

// ----------[ Computed ]----------

const href = computed(() => linkOf(props.action));

// ----------[ Methods ]----------

function press(): void {
    if (href.value === undefined) choose(props.action);
}
</script>

<template>
    <template v-if="action.options.length > 0">
        <Menu :label="action.label" :trigger-class="TRIGGER" data-page-primary-options>
            <template #trigger><Icon name="plus" :size="16" /></template>
            <template v-for="option in [action, ...action.options]" :key="option.label">
                <PageActionMenuItem :action="option" />
            </template>
        </Menu>
    </template>
    <template v-else>
        <IconButton icon="plus" size="lg" round :label="action.label" :href="href" data-page-primary @click="press" />
    </template>
</template>
