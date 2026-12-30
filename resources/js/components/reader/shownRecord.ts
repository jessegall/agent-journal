import type {
    MenuData,
    PageActionData,
    PageMenuActionData,
    ReaderActionsData,
    ReaderAdditionData,
    ReaderPillData,
    ReaderSectionPartData,
    ReaderSettingData,
    ReaderTextPartData,
    ReaderTitleExtensionData,
    RecordReaderData,
} from "@/generated/types/core";

/** The values a page sends around a record, each read again by itself. */
export type RecordParts = {
    recordSettings: ReaderSettingData[];
    recordActions: ReaderActionsData;
    recordOwners: ReaderAdditionData;
    recordAdditions: ReaderAdditionData;
    recordMarks: ReaderTitleExtensionData[];
    recordComments: ReaderAdditionData;
};

/** A record with everything its reader draws: what it says of itself with what stands around it. */
export type ShownRecord = RecordReaderData & {
    readonly settings: ReaderSettingData[];
    readonly pills: ReaderPillData[];
    readonly leadingActions: PageActionData[];
    readonly titleExtensions: ReaderTitleExtensionData[];
    readonly textPart?: ReaderTextPartData;
    readonly sectionPart?: ReaderSectionPartData;
};

/** The parts among the values of a page, to hand on to the reader of its record. */
export function partsOf(page: RecordParts): RecordParts {
    return {
        recordSettings: page.recordSettings,
        recordActions: page.recordActions,
        recordOwners: page.recordOwners,
        recordAdditions: page.recordAdditions,
        recordMarks: page.recordMarks,
        recordComments: page.recordComments,
    };
}

/** The leading actions of a menu the page holds already, such as that of a file. */
function leadingActionsOf(menu: MenuData | null): PageActionData[] {
    const items = menu?.groups.find((group) => group.key === "primary")?.items ?? [];

    return items.flatMap((item) => (item.action?.type === "page" ? [(item.action as PageMenuActionData).page] : []));
}

/** The record as its reader draws it; one whose page sends no parts has only what it says of itself. */
export function shownRecordOf(reader: RecordReaderData, parts: Partial<RecordParts>): ShownRecord {
    const additions = [parts.recordOwners, parts.recordAdditions, parts.recordComments].filter(
        (addition) => addition !== undefined,
    );

    return {
        ...reader,
        subtitle: additions.find((addition) => addition.subtitle !== undefined)?.subtitle ?? reader.subtitle,
        settings: [...reader.settings, ...(parts.recordSettings ?? [])],
        pills: [...reader.pills, ...additions.flatMap((addition) => addition.pills)],
        fields: [...reader.fields, ...additions.flatMap((addition) => addition.fields)],
        sections: [...reader.sections, ...additions.flatMap((addition) => addition.sections)],
        leadingActions: [
            ...additions.flatMap((addition) => addition.leadingActions),
            ...(parts.recordActions?.actions ?? []),
            ...leadingActionsOf(reader.menu),
        ],
        titleExtensions: parts.recordMarks ?? [],
        textPart: additions.find((addition) => addition.textPart !== undefined)?.textPart,
        sectionPart: additions.find((addition) => addition.sectionPart !== undefined)?.sectionPart,
    };
}
