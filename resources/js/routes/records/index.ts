import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
export const menu = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: menu.url(options),
    method: 'get',
})

menu.definition = {
    methods: ["get","head"],
    url: '/records/menu',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
menu.url = (options?: RouteQueryOptions) => {
    return menu.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
menu.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: menu.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
menu.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: menu.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
const menuForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: menu.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
menuForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: menu.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
menuForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: menu.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

menu.form = menuForm

const records = {
    menu: Object.assign(menu, menu),
}

export default records