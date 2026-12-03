import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
export const version = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: version.url(options),
    method: 'get',
})

version.definition = {
    methods: ["get","head"],
    url: '/text/version',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
version.url = (options?: RouteQueryOptions) => {
    return version.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
version.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: version.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
version.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: version.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
const versionForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: version.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
versionForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: version.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:17
* @route '/text/version'
*/
versionForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: version.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

version.form = versionForm

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
export const sections = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sections.url(options),
    method: 'get',
})

sections.definition = {
    methods: ["get","head"],
    url: '/text/sections',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
sections.url = (options?: RouteQueryOptions) => {
    return sections.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
sections.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sections.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
sections.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sections.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
const sectionsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sections.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
sectionsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sections.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextSectionsController::__invoke
* @see app/Http/Controllers/Text/TextSectionsController.php:17
* @route '/text/sections'
*/
sectionsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sections.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sections.form = sectionsForm

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
export const read = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: read.url(options),
    method: 'get',
})

read.definition = {
    methods: ["get","head"],
    url: '/text/read',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
read.url = (options?: RouteQueryOptions) => {
    return read.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
read.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: read.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
read.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: read.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
const readForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: read.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
readForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: read.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
readForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: read.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

read.form = readForm

const text = {
    version: Object.assign(version, version),
    sections: Object.assign(sections, sections),
    read: Object.assign(read, read),
}

export default text