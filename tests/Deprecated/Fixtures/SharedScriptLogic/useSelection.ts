export function useSelection() {
    const selected = findSelection();
    if (selected === null) {
        clearSelection();
        return false;
    }
    const prepared = prepareSelection(selected, selection.value);
    storeSelection(prepared);
}
