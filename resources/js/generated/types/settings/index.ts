import { ContainerUsage, MachineUsage } from '../core';
export type BooleanValueData = {
readonly value: boolean,
readonly type: 'boolean',
};
export type DecimalConstraintsData = {
readonly precision: number,
readonly scale: number,
readonly minimum?: string,
readonly maximum?: string,
readonly type: 'decimal',
};
export type DecimalValueData = {
readonly value: string,
readonly type: 'decimal',
};
export type GroupAvailability = 'always' | 'enabled' | 'disabled' | 'invalid';
export type IntegerChoiceConstraintsData = {
readonly options: IntegerChoiceOptionData[],
readonly type: 'integerChoice',
};
export type IntegerChoiceOptionData = {
readonly value: number,
readonly label: string,
};
export type IntegerChoiceValueData = {
readonly value: number,
readonly type: 'integerChoice',
};
export type IntegerConstraintsData = {
readonly minimum: number,
readonly maximum: number,
readonly type: 'integer',
};
export type IntegerValueData = {
readonly value: number,
readonly type: 'integer',
};
export type InvalidValueData = {
readonly type: 'invalid',
};
export type PlainGroupAvailabilityData = {
readonly state: GroupAvailability,
};
export type RequestHeaderData = {
readonly name: string,
readonly value: string | null,
readonly isMasked: boolean,
};
export type RequestLogEntryData = {
requestBody: string | null,
isRequestBodyCut: boolean,
responseContentType: string | null,
responseBody: string | null,
isResponseBodyCut: boolean,
queriesRun: number,
modelsLoaded: number,
readonly item: RequestLogListItemData,
readonly requestHeaders: RequestHeaderData[],
readonly maskedMark: string,
};
export type RequestLogListItemData = {
method: string,
path: string,
routeName: string | null,
status: number,
durationMs: number,
readonly id: string,
readonly createdAt: string,
readonly actorType: string | null,
readonly actorId: string | null,
};
export type RequestLogPageData = {
readonly items: RequestLogListItemData[],
readonly total: number,
readonly matching: number,
readonly limit: number,
readonly slowMs: number,
readonly nextBeforeId: string | null,
};
export type RequestLogPageInput = {
readonly statusClass: number | null,
readonly method: string | null,
readonly search: string | null,
readonly actorType: string | null,
readonly isSlowOnly: boolean,
readonly beforeId: string | null,
};
export type ServiceCountData = {
readonly isAvailable: boolean,
readonly count: number,
};
export type ServiceGroup = 'engine' | 'agents';
export type ServiceListItemData = {
name: string,
role: string | null,
health: string,
startedAt: string | null,
restarts: number,
readonly isRunning: boolean,
readonly state: string,
readonly detail: string | null,
readonly usage?: ContainerUsage | null,
};
export type ServiceLogData = {
readonly text: string | null,
readonly lineLimit: number,
};
export type ServiceLogInput = {
readonly group: ServiceGroup,
readonly name: string,
};
export type ServiceSummaryData = {
readonly engine: ServiceCountData,
readonly agents: ServiceCountData,
readonly engineDown: number,
readonly observedAt: string | null,
readonly machine: MachineUsage | null,
};
export type ServicesPageData = {
readonly group: ServiceGroup,
readonly isAvailable: boolean,
readonly observedAt: string | null,
readonly items: ServiceListItemData[],
};
export type SettingAvailability = 'available' | 'group_disabled' | 'group_invalid';
export type SettingData = {
readonly identity: SettingIdentityData,
readonly label: string,
readonly type: SettingType,
readonly source: SettingSource,
readonly availability: SettingAvailability,
readonly default: StringValueData | BooleanValueData | IntegerValueData | DecimalValueData | StringChoiceValueData | IntegerChoiceValueData,
readonly constraints?: StringConstraintsData | IntegerConstraintsData | DecimalConstraintsData | StringChoiceConstraintsData | IntegerChoiceConstraintsData,
readonly configured?: StringValueData | BooleanValueData | IntegerValueData | DecimalValueData | StringChoiceValueData | IntegerChoiceValueData | InvalidValueData,
readonly description: string | null,
};
export type SettingGroupData = {
readonly identity: SettingIdentityData,
readonly label: string,
readonly availability: PlainGroupAvailabilityData | ToggleGroupAvailabilityData,
readonly settings: SettingData[],
readonly description: string | null,
};
export type SettingIdentityData = {
readonly owner: string,
readonly key: string,
readonly canonicalKey: string,
};
export type SettingSource = 'default' | 'override';
export type SettingTarget = 'setting' | 'group';
export type SettingType = 'string' | 'boolean' | 'integer' | 'decimal' | 'choice';
export type SettingsCatalogueData = {
readonly owner: string,
readonly title: string,
readonly revision: number,
readonly groups: SettingGroupData[],
};
export type SettingsOutcome = 'changed' | 'unchanged';
export type StringChoiceConstraintsData = {
readonly options: StringChoiceOptionData[],
readonly type: 'stringChoice',
};
export type StringChoiceOptionData = {
readonly value: string,
readonly label: string,
};
export type StringChoiceValueData = {
readonly value: string,
readonly type: 'stringChoice',
};
export type StringConstraintsData = {
readonly minimumLength: number,
readonly maximumLength: number,
readonly type: 'string',
};
export type StringValueData = {
readonly value: string,
readonly type: 'string',
};
export type ToggleGroupAvailabilityData = {
readonly state: GroupAvailability,
readonly isDefaultEnabled: boolean,
};
