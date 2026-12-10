import type { DocumentPanelData, ReportPanelData } from "@generated/types/documents";

const DOCUMENT_FIELDS: readonly (keyof DocumentPanelData)[] = ["number", "title", "revision", "createdAt", "bodyHtml"];
const REPORT_FIELDS: readonly (keyof ReportPanelData)[] = ["number", "title", "filedAt", "bodyHtml"];

/**
 * The checks a panel's reply passes before it shows: every field the panel reads is there, as text.
 */
function hasTextFields(value: unknown, fields: readonly string[]): value is Record<string, string> {
    if (typeof value !== "object" || value === null) return false;

    return fields.every((field) => typeof (value as Record<string, unknown>)[field] === "string");
}

export function isDocumentPanelData(value: unknown): value is DocumentPanelData {
    return hasTextFields(value, DOCUMENT_FIELDS);
}

export function isReportPanelData(value: unknown): value is ReportPanelData {
    return hasTextFields(value, REPORT_FIELDS);
}
