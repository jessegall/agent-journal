import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:24
* @route '/chats/{inbox}/questions/{question}/answer'
*/
const AnswerChatQuestionController = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AnswerChatQuestionController.url(args, options),
    method: 'post',
})

AnswerChatQuestionController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/questions/{question}/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:24
* @route '/chats/{inbox}/questions/{question}/answer'
*/
AnswerChatQuestionController.url = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions) => {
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

    return AnswerChatQuestionController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{question}', parsedArgs.question.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:24
* @route '/chats/{inbox}/questions/{question}/answer'
*/
AnswerChatQuestionController.post = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AnswerChatQuestionController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:24
* @route '/chats/{inbox}/questions/{question}/answer'
*/
const AnswerChatQuestionControllerForm = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AnswerChatQuestionController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerChatQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerChatQuestionController.php:24
* @route '/chats/{inbox}/questions/{question}/answer'
*/
AnswerChatQuestionControllerForm.post = (args: { inbox: string | number, question: string | number } | [inbox: string | number, question: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AnswerChatQuestionController.url(args, options),
    method: 'post',
})

AnswerChatQuestionController.form = AnswerChatQuestionControllerForm

export default AnswerChatQuestionController