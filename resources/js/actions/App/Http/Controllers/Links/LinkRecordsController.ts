import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
const LinkRecordsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LinkRecordsController.url(options),
    method: 'post',
})

LinkRecordsController.definition = {
    methods: ["post"],
    url: '/links/add',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
LinkRecordsController.url = (options?: RouteQueryOptions) => {
    return LinkRecordsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
LinkRecordsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LinkRecordsController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
const LinkRecordsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LinkRecordsController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
LinkRecordsControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LinkRecordsController.url(options),
    method: 'post',
})

LinkRecordsController.form = LinkRecordsControllerForm

export default LinkRecordsController