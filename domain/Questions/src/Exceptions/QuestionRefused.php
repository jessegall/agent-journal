<?php

declare(strict_types=1);

namespace Domain\Questions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Questions\Enums\QuestionStatus;

/**
 * Thrown when a change to a question is refused.
 */
final class QuestionRefused extends DomainRefusal
{
    /**
     * The field a late answer is refused under, which no form shows, as the question then shows how it ended.
     */
    public const string CLOSED_FIELD = 'closed';

    /**
     * The refusal for answering a question that has ended.
     */
    public static function closed(int $number): self
    {
        $status = QuestionStatus::Answered->value;

        $message = __('questions.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]);

        return new self('question.ended', $message, self::CLOSED_FIELD);
    }

    /**
     * The refusal for moving a question that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('question.ended', __('questions.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for an answer of the agent above the one that asked while a user keeps such answers to themselves.
     */
    public static function forTheUser(int $number): self
    {
        return new self('question.for_the_user', __('questions.refused.for_the_user', ['number' => $number]));
    }

    /**
     * The refusal for an agent that answers or changes a question only a user may answer.
     */
    public static function userOnly(int $number): self
    {
        return new self('question.user_only', __('questions.refused.user_only', ['number' => $number]));
    }

    /**
     * The refusal for a withdrawal by somebody who did not ask the question and is no user who may change it.
     */
    public static function notYours(int $number): self
    {
        return new self('question.not_yours', __('questions.refused.not_yours', ['number' => $number]));
    }

    /**
     * The refusal for calling a question answered without giving its answer.
     */
    public static function withoutAnswer(int $number): self
    {
        return new self('question.without_answer', __('questions.refused.without_answer', ['number' => $number]));
    }

    /**
     * The refusal for showing something that is no record, such as a path on disk.
     */
    public static function notARecord(string $record): self
    {
        return new self('question.not_a_record', __('questions.refused.not_a_record', ['record' => $record]));
    }

    /**
     * The refusal for showing a record of a type no question shows.
     */
    public static function notShowable(string $record): self
    {
        return new self('question.not_showable', __('questions.refused.not_showable', ['record' => $record]));
    }

    /**
     * The refusal for showing a record that is not there or that the actor may not read.
     */
    public static function unreadable(string $record): self
    {
        return new self('question.unreadable', __('questions.refused.unreadable', ['record' => $record]));
    }

    /**
     * The refusal for a picture that is too large to show.
     */
    public static function pictureTooLarge(string $name): self
    {
        return new self('question.picture_too_large', __('questions.refused.picture_too_large', ['name' => $name]));
    }

    /**
     * The refusal for an answer that neither accepts nor refuses what is shown.
     */
    public static function withoutVerdict(int $number): self
    {
        return new self('question.without_verdict', __('questions.refused.without_verdict', ['number' => $number]));
    }

    /**
     * The refusal for a refusal without a reason.
     */
    public static function withoutReason(int $number): self
    {
        return new self('question.without_reason', __('questions.refused.without_reason', ['number' => $number]));
    }

    /**
     * The refusal for an answer to a version that was replaced.
     */
    public static function newerVersion(int $version): self
    {
        return new self('question.newer_version', __('questions.refused.newer_version', ['version' => $version]));
    }

    /**
     * An artifact that has no version to show yet.
     */
    public static function notPublished(string $record): self
    {
        return new self('question.not_published', __('questions.refused.not_published', ['record' => $record]));
    }

    /**
     * A version more than a question can have.
     */
    public static function tooManyVersions(int $number, int $limit): self
    {
        return new self('question.too_many_versions', __('questions.refused.too_many_versions', [
            'number' => $number,
            'limit' => $limit,
        ]));
    }

    /**
     * An answer to what is shown that names no version.
     */
    public static function withoutVersion(int $number, int $version): self
    {
        return new self('question.without_version', __('questions.refused.without_version', [
            'number' => $number,
            'version' => $version,
        ]));
    }

    /**
     * A new title or context for what is shown, without a new version of it.
     */
    public static function wordsWithoutVersion(int $number): self
    {
        return new self('question.words_without_version', __('questions.refused.words_without_version', [
            'number' => $number,
        ]));
    }

    /**
     * The refusal for a new version of a question that was not refused.
     */
    public static function notDenied(int $number): self
    {
        return new self('question.not_denied', __('questions.refused.not_denied', ['number' => $number]));
    }
}
