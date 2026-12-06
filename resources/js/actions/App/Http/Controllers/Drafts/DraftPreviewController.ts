import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
const DraftPreviewController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DraftPreviewController.url(options),
    method: 'post',
})

DraftPreviewController.definition = {
    methods: ["post"],
    url: '/drafts/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
DraftPreviewController.url = (options?: RouteQueryOptions) => {
    return DraftPreviewController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
DraftPreviewController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DraftPreviewController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
const DraftPreviewControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DraftPreviewController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Drafts\DraftPreviewController::__invoke
* @see app/Http/Controllers/Drafts/DraftPreviewController.php:15
* @route '/drafts/preview'
*/
DraftPreviewControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DraftPreviewController.url(options),
    method: 'post',
})

DraftPreviewController.form = DraftPreviewControllerForm

export default DraftPreviewController