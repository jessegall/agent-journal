import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
const SettingsPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsPage.url(options),
    method: 'get',
})

SettingsPage.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
SettingsPage.url = (options?: RouteQueryOptions) => {
    return SettingsPage.definition.url + queryParams(options)
}

/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
SettingsPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsPage.url(options),
    method: 'get',
})

/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
SettingsPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsPage.url(options),
    method: 'head',
})

/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
const SettingsPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsPage.url(options),
    method: 'get',
})

/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
SettingsPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsPage.url(options),
    method: 'get',
})

/**
* @see \App\Http\Pages\SettingsPage::__invoke
* @see Http/Pages/SettingsPage.php:18
* @route '/settings'
*/
SettingsPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsPage.form = SettingsPageForm

export default SettingsPage