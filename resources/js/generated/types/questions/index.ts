export type QuestionAnswerNoticeResource = {
readonly id: string,
readonly questionId: string,
readonly recipientType: string,
readonly recipientId: string,
readonly deliveredAt: string | null,
readonly readAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type QuestionResource = {
readonly id: string,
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
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type QuestionType = 'open' | 'choice';
