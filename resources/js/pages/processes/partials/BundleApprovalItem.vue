<script setup lang="ts">
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import { approveRuleBundle } from "@generated/routes/processes";
import type { BundleListItemData } from "@generated/types/processes";
import { useHostKey } from "@shared/hostKey";
import { useKeyedForm } from "@shared/keyedPost";

const props = defineProps<{ bundle: BundleListItemData }>();
const host = useHostKey();
const { form, send, retry, uncertain, checkingReceipt } = useKeyedForm();

function approve(): void {
    const { module, version, digest } = props.bundle;

    send(
        approveRuleBundle(),
        { module, version, digest },
        crypto.randomUUID(),
        {
            onUncertain: () => undefined,
        },
        [host],
    );
}
</script>

<template>
    <li class="flex flex-wrap items-center gap-2">
        <span>{{ bundle.module }} {{ bundle.version }} ({{ bundle.digest.slice(0, 12) }}):</span>
        <span>{{ bundle.rules.join(", ") }}</span>
        <Button v-if="uncertain" variant="bordered" :pending="checkingReceipt" @click="retry">Check activation</Button>
        <Button v-else variant="bordered" :pending="form.processing" @click="approve">Activate this bundle</Button>
        <FormErrors :errors="form.errors" />
    </li>
</template>
