<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import CodeGrid from "@components/display/CodeGrid.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import CopyButton from "@components/button/CopyButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { BackupCodesSetupPage } from "@generated/types/core";

/**
 * The backup codes to keep, with Copy and Download, and the way on once they are saved.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<BackupCodesSetupPage>>();

// ----------[ Methods ]----------

function codesText(): string {
    return `${props.codes.join("\n")}\n`;
}

function download(): void {
    const file = new Blob([codesText()], { type: "text/plain" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(file);
    link.download = props.downloadName;
    link.click();
    URL.revokeObjectURL(link.href);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="router.visit(props.nextHref)">
        <CodeGrid :codes="codes" />
        <div class="flex gap-2" data-setup-code-actions>
            <CopyButton :text="codesText()" :copy-label="copyLabel" :copied-label="copiedLabel" data-setup-copy />
            <SecondaryButton size="small" data-setup-download @click="download">{{ downloadLabel }}</SecondaryButton>
        </div>
    </SetupStepPageLayout>
</template>
