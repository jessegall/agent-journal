<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { ChatAutomationReaderData } from "@generated/types/automation";

/**
 * The menu of the page of an automation.
 */

// ----------[ Setup ]----------

defineProps<{
    automationReader: ChatAutomationReaderData;
}>();
</script>

<template>
    <Menu :label="automationReader.menuLabel" align="left">
        <PageActionMenuItem :action="automationReader.openChat" />
        <template v-if="automationReader.automations.canChange">
            <PageActionMenuItem :action="automationReader.automation.delete" />
        </template>
    </Menu>
</template>
