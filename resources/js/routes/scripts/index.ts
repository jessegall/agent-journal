import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
export const show = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/scripts/{script}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
show.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { script: args }
    }

    if (Array.isArray(args)) {
        args = {
            script: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
    }

    return show.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
show.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
show.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
const showForm = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
showForm.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:38
* @route '/scripts/{script}'
*/
showForm.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const scripts = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default scripts