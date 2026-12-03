<script setup lang="ts">
import Card from "@library/Card";
import HintText from "@library/HintText";
import NameBlock from "@library/NameBlock";
import Stack from "@library/Stack";
import type { LinkedFolderSection } from "@library/CoreTypes";

/**
 * Where a project linked from another computer lives: the folder's path, its computer, and what the journal does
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
