<template>
    <ListPageLayout :layout="layout">
        <template #top><PageHeader title="Notes" /></template>
        <template #list><EmptyState title="No notes" /></template>
    </ListPageLayout>
</template>
