<script setup lang="ts">
import type { SharingPartialsDetails } from '@/generated/types/sharing';

defineProps<{ node: SharingPartialsDetails }>();
</script>

<template>
    <section class="flex flex-col gap-3" aria-label="Share details">
        <dl class="grid grid-cols-[auto_1fr] gap-x-2">
            <dt>State</dt><dd>{{ node.state }}</dd>
            <dt>Record</dt><dd>{{ node.recordType }}</dd>
            <dt>Gateway</dt><dd>{{ node.gateway ?? 'None yet' }}</dd>
            <dt>Expires</dt><dd><time :datetime="node.expires">{{ new Date(node.expires).toLocaleString() }}</time></dd>
        </dl>
        <p v-if="node.members.length === 0" class="text-text-3">No linked record is shared with it.</p>
        <ul v-else>
            <li v-for="member in node.members" :key="member.targetId">{{ member.targetType }}</li>
        </ul>
    </section>
</template>
