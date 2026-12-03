import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/profiles/draft/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
showForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

show.form = showForm

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
export const save = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/profiles/draft/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
save.url = (options?: RouteQueryOptions) => {
    return save.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
save.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
const saveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
saveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

save.form = saveForm

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
export const check = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: check.url(options),
    method: 'post',
})

check.definition = {
    methods: ["post"],
    url: '/profiles/draft/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
check.url = (options?: RouteQueryOptions) => {
    return check.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
check.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: check.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
const checkForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: check.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
checkForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: check.url(options),
    method: 'post',
})

check.form = checkForm

const draft = {
    show: Object.assign(show, show),
    save: Object.assign(save, save),
    check: Object.assign(check, check),
}

export default draft