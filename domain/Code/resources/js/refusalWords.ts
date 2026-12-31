import type { IconName } from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ProjectQuestionType, ProjectReadRefusal } from "@generated/types/projects";

/** What stands in the place of a folder or file that is not given. */
export type RefusalWords = { title: string; text?: string; details?: string; icon?: IconName };

const WORDS: Record<ProjectReadRefusal, RefusalWords> = {
    preparing: {
        title: translate("code.frontend.file.preparing"),
        text: translate("code.frontend.file.preparing_text"),
    },
    not_connected: {
        title: translate("code.frontend.files.not_connected"),
        text: translate("code.frontend.files.not_connected_text"),
        icon: "laptop",
    },
    program_unavailable: {
        title: translate("code.frontend.files.program_unavailable"),
        text: translate("code.frontend.files.program_unavailable_text"),
        icon: "warn",
    },
    service_unreachable: {
        title: translate("code.frontend.files.service_unreachable"),
        details: translate("code.frontend.files.service_unreachable_details"),
        icon: "warn",
    },
    copy_away: {
        title: translate("code.frontend.files.copy_away"),
        text: translate("code.frontend.files.copy_away_text"),
        icon: "laptop",
    },
    copy_gone: {
        title: translate("code.frontend.files.copy_gone"),
        text: translate("code.frontend.files.copy_gone_text"),
        icon: "folder",
    },
    without_files: {
        title: translate("code.frontend.files.without_files"),
        text: translate("code.frontend.files.without_files_text"),
        icon: "folder",
    },
    private: {
        title: translate("code.frontend.file.private"),
        text: translate("code.frontend.file.private_text"),
        icon: "lock",
    },
    link: {
        title: translate("code.frontend.file.link"),
        text: translate("code.frontend.file.link_text"),
        icon: "link",
    },
    missing: {
        title: translate("code.frontend.file.missing"),
        text: translate("code.frontend.file.missing_text"),
        icon: "file",
    },
    too_large: {
        title: translate("code.frontend.file.too_large"),
        text: translate("code.frontend.file.too_large_text"),
        icon: "file",
    },
    binary: {
        title: translate("code.frontend.file.binary"),
        text: translate("code.frontend.file.binary_text"),
        icon: "file",
    },
    unreadable: {
        title: translate("code.frontend.file.unreadable"),
        text: translate("code.frontend.file.unreadable_text"),
        icon: "warn",
    },
    not_able: {
        title: translate("code.frontend.files.not_able"),
        text: translate("code.frontend.files.not_able_text"),
        icon: "warn",
    },
    malformed: {
        title: translate("code.frontend.file.unreadable"),
        text: translate("code.frontend.file.unreadable_text"),
        icon: "warn",
    },
};

/** The words for why a folder or a file is not given. */
export function refusalWords(refusal: ProjectReadRefusal, type: ProjectQuestionType): RefusalWords {
    if (type === "folder" && refusal === "missing") {
        return { ...WORDS.missing, title: translate("code.frontend.files.missing"), icon: "folder" };
    }

    if (type === "folder" && (refusal === "unreadable" || refusal === "malformed")) {
        return { ...WORDS.unreadable, text: translate("code.frontend.files.unreadable_text") };
    }

    return WORDS[refusal];
}
