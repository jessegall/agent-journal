import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
export const questions = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: questions.url(options),
    method: 'post',
})

questions.definition = {
    methods: ["post"],
    url: '/drafts/questions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
questions.url = (options?: RouteQueryOptions) => {
    return questions.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
questions.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: questions.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
const questionsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: questions.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
questionsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: questions.url(options),
    method: 'post',
})

questions.form = questionsForm

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/drafts/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
const previewForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: preview.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
previewForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: preview.url(options),
    method: 'post',
})

preview.form = previewForm

const drafts = {
    questions: Object.assign(questions, questions),
    preview: Object.assign(preview, preview),
}

export default drafts