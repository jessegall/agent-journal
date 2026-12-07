import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
export const add = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: add.url(options),
    method: 'post',
})

add.definition = {
    methods: ["post"],
    url: '/links/add',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
add.url = (options?: RouteQueryOptions) => {
    return add.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
add.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: add.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
const addForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: add.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\LinkRecordsController::__invoke
* @see app/Http/Controllers/Links/LinkRecordsController.php:19
* @route '/links/add'
*/
addForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: add.url(options),
    method: 'post',
})

add.form = addForm

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:19
* @route '/links/remove'
*/
export const remove = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(options),
    method: 'post',
})

remove.definition = {
    methods: ["post"],
    url: '/links/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:19
* @route '/links/remove'
*/
remove.url = (options?: RouteQueryOptions) => {
    return remove.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:19
* @route '/links/remove'
*/
remove.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:19
* @route '/links/remove'
*/
const removeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Links\UnlinkRecordsController::__invoke
* @see app/Http/Controllers/Links/UnlinkRecordsController.php:19
* @route '/links/remove'
*/
removeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(options),
    method: 'post',
})

remove.form = removeForm

const links = {
    add: Object.assign(add, add),
    remove: Object.assign(remove, remove),
}

export default links