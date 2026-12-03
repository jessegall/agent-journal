<script setup lang="ts">
import Card from "@components/layout/Card.vue";
import HintText from "@components/Text/HintText.vue";
import NameBlock from "@components/Text/NameBlock.vue";
import Stack from "@components/layout/Stack.vue";
import type { LinkedFolderSection } from "@shared/CoreTypes";

/**
 * Where a project linked from another machine lives: the folder's path, its machine, and what the journal does
 * with it.
 */
defineProps<{ folder: LinkedFolderSection }>();
</script>

<template>
    <Stack gap="tight" data-linked-folder>
        <Card tone="plain" radius="field">
            <NameBlock tight mono>
                <template #title>{{ folder.path }}</template>
                <template #subline>On {{ folder.hostMachineName }}</template>
            </NameBlock>
        </Card>
        <HintText>{{ folder.line }}</HintText>
    </Stack>
</template>
