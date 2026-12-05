import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
const TextSectionsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TextSectionsController.url(options),
    method: 'get',
})

TextSectionsController.definition = {
    methods: ["get","head"],
    url: '/text/sections',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
TextSectionsController.url = (options?: RouteQueryOptions) => {
    return TextSectionsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
TextSectionsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TextSectionsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
TextSectionsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TextSectionsController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
const TextSectionsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TextSectionsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
TextSectionsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TextSectionsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:15
* @route '/text/sections'
*/
TextSectionsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TextSectionsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

TextSectionsController.form = TextSectionsControllerForm

export default TextSectionsController