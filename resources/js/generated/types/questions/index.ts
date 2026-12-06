export type QuestionAnswerNoticeResource = {
readonly questionId: string,
readonly recipientType: string,
readonly recipientId: string,
readonly deliveredAt: string | null,
readonly readAt: string | null,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type QuestionResource = {
readonly projectId: string,
readonly inboxId: string,
readonly senderType: string,
readonly senderId: string,
readonly targetType: string,
readonly targetId: string,
readonly text: string,
readonly type: QuestionType,
readonly answer: string | null,
readonly answeredAt: string | null,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type QuestionType = 'open' | 'choice';
