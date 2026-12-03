import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
const AnswerQuestionController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AnswerQuestionController.url(options),
    method: 'post',
})

AnswerQuestionController.definition = {
    methods: ["post"],
    url: '/chat/questions/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
AnswerQuestionController.url = (options?: RouteQueryOptions) => {
    return AnswerQuestionController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
AnswerQuestionController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AnswerQuestionController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
const AnswerQuestionControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AnswerQuestionController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
AnswerQuestionControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AnswerQuestionController.url(options),
    method: 'post',
})

AnswerQuestionController.form = AnswerQuestionControllerForm

export default AnswerQuestionController