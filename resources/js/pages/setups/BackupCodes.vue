<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import CodeGrid from "@components/display/CodeGrid.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { BackupCodesSetupPage } from "@generated/types/core";

/**
 * The backup codes to keep, with Copy and Download, and the way on once they are saved.
 */
const props = defineProps<Required<BackupCodesSetupPage>>();
const isCopied = ref(false);

function codesText(): string {
    return `${props.codes.join("\n")}\n`;
}

async function copy(): Promise<void> {
    await navigator.clipboard.writeText(codesText());
    isCopied.value = true;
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
            <Button variant="bordered" size="sm" data-setup-copy @click="copy">{{ isCopied ? copiedLabel : copyLabel }}</Button>
            <Button variant="bordered" size="sm" data-setup-download @click="download">{{ downloadLabel }}</Button>
        </div>
    </SetupStepPageLayout>
</template>
