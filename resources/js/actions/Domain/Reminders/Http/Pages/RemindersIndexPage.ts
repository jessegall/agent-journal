import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
const RemindersIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RemindersIndexPage.url(options),
    method: 'get',
})

RemindersIndexPage.definition = {
    methods: ["get","head"],
    url: '/reminders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
RemindersIndexPage.url = (options?: RouteQueryOptions) => {
    return RemindersIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
RemindersIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RemindersIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
RemindersIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RemindersIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
const RemindersIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RemindersIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
RemindersIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RemindersIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:38
* @route '/reminders'
*/
RemindersIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RemindersIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RemindersIndexPage.form = RemindersIndexPageForm

export default RemindersIndexPage