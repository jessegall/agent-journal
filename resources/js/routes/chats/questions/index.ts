import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:26
* @route '/chats/{inbox}/questions/{question}/answer'
*/
export const answer = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answer.url(args, options),
    method: 'post',
})

answer.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/questions/{question}/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:26
* @route '/chats/{inbox}/questions/{question}/answer'
*/
answer.url = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            question: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        question: args.question,
    }

    return answer.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{question}', parsedArgs.question.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:26
* @route '/chats/{inbox}/questions/{question}/answer'
*/
answer.post = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answer.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:26
* @route '/chats/{inbox}/questions/{question}/answer'
*/
const answerForm = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answer.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:26
* @route '/chats/{inbox}/questions/{question}/answer'
*/
answerForm.post = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answer.url(args, options),
    method: 'post',
})

answer.form = answerForm

const questions = {
    answer: Object.assign(answer, answer),
}

export default questions