import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:18
* @route '/links/remove'
*/
const UnlinkRecordsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnlinkRecordsController.url(options),
    method: 'post',
})

UnlinkRecordsController.definition = {
    methods: ["post"],
    url: '/links/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:18
* @route '/links/remove'
*/
UnlinkRecordsController.url = (options?: RouteQueryOptions) => {
    return UnlinkRecordsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:18
* @route '/links/remove'
*/
UnlinkRecordsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnlinkRecordsController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:18
* @route '/links/remove'
*/
const UnlinkRecordsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UnlinkRecordsController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:18
* @route '/links/remove'
*/
UnlinkRecordsControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UnlinkRecordsController.url(options),
    method: 'post',
})

UnlinkRecordsController.form = UnlinkRecordsControllerForm

export default UnlinkRecordsController