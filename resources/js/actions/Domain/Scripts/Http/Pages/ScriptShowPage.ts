import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
const ScriptShowPage = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptShowPage.url(args, options),
    method: 'get',
})

ScriptShowPage.definition = {
    methods: ["get","head"],
    url: '/scripts/{script}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
ScriptShowPage.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ScriptShowPage.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
ScriptShowPage.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
ScriptShowPage.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
const ScriptShowPageForm = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
ScriptShowPageForm.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptShowPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptShowPage.php:30
* @route '/scripts/{script}'
*/
ScriptShowPageForm.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptShowPage.form = ScriptShowPageForm

export default ScriptShowPage