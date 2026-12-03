<script setup lang="ts">
import Tooltip from "@components/display/Tooltip.vue";
import Meter from "@components/display/Meter.vue";
defineProps<{ value?: number; tip?: string; amountLeft?: string }>();
</script>

<template>
    <template v-if="amountLeft">
                <span class="text-small text-text-2 tabular-nums">{{ amountLeft }}</span>
            </template>
            <template v-else-if="value === undefined">
                <span class="text-small text-text-3">Usage unavailable</span>
            </template>
            <template v-else>
                <Tooltip :text="tip ?? ''">
                    <template #default="{ describedBy }">
                        <Meter
                            :aria-describedby="describedBy"
                            size="md"
                            :width="84"
                            :value="value"
                            :label="`${value}% used`"
                        />
                    </template>
                </Tooltip>
            </template>
</template>
