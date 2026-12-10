import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
const ScriptsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptsIndexPage.url(options),
    method: 'get',
})

ScriptsIndexPage.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
ScriptsIndexPage.url = (options?: RouteQueryOptions) => {
    return ScriptsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
ScriptsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
ScriptsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
const ScriptsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
ScriptsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Pages\ScriptsIndexPage::__invoke
* @see domain/Scripts/src/Http/Pages/ScriptsIndexPage.php:38
* @route '/scripts'
*/
ScriptsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptsIndexPage.form = ScriptsIndexPageForm

export default ScriptsIndexPage