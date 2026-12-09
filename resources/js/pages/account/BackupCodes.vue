<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import CodeGrid from "@components/display/CodeGrid.vue";
import { copyText } from "@shared/clipboard";
import { downloadText } from "@shared/downloadText";
import { computed } from "vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { done } from "@/routes/account-setup";
import type { AccountBackupCodesPage } from "@generated/types/core";

/**
 * The backup codes of the two-step sign-in just turned on, to copy or download, and I've saved them to go on.
 */
const props = defineProps<AccountBackupCodesPage>();

const text = computed(() => props.codes.join("\n"));
</script>

<template>
    <SetupPageLayout :header="header" :layout="layout" @primary="router.visit(done().url)">
        <CodeGrid :codes="codes" :label="codesLabel" />
        <template #leading>
            <Button variant="bordered" data-account-copy-codes @click="copyText(text)">{{ copyLabel }}</Button>
            <Button variant="bordered" data-account-download-codes @click="downloadText(text, fileName)">{{
                downloadLabel
            }}</Button>
        </template>
    </SetupPageLayout>
</template>
