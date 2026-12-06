import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
const DraftQuestionsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DraftQuestionsController.url(options),
    method: 'post',
})

DraftQuestionsController.definition = {
    methods: ["post"],
    url: '/drafts/questions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
DraftQuestionsController.url = (options?: RouteQueryOptions) => {
    return DraftQuestionsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
DraftQuestionsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DraftQuestionsController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
const DraftQuestionsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DraftQuestionsController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftQuestionsController::__invoke
* @see app/Http/Controllers/Drafts/DraftQuestionsController.php:15
* @route '/drafts/questions'
*/
DraftQuestionsControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DraftQuestionsController.url(options),
    method: 'post',
})

DraftQuestionsController.form = DraftQuestionsControllerForm

export default DraftQuestionsController