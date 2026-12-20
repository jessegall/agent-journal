<script setup lang="ts">
defineProps<{ notes: string[]; notice?: string }>();
</script>

<template>
    <div>
        <template v-if="notes.length === 0"><p class="text-text-3">None</p></template>
        <template v-else><ul>
            <template v-for="note in notes" :key="note"><li class="truncate">
                <template v-if="note === notice"><strong>{{ note }}</strong></template>
            </li></template>
        </ul></template>
        <Transition>
            <p v-if="notice">{{ notice }}</p>
        </Transition>
    </div>
</template>
