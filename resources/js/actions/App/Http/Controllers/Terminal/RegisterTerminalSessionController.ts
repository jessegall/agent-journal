import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:21
* @route '/terminal/sessions'
*/
const RegisterTerminalSessionController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RegisterTerminalSessionController.url(options),
    method: 'post',
})

RegisterTerminalSessionController.definition = {
    methods: ["post"],
    url: '/terminal/sessions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:21
* @route '/terminal/sessions'
*/
RegisterTerminalSessionController.url = (options?: RouteQueryOptions) => {
    return RegisterTerminalSessionController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:21
* @route '/terminal/sessions'
*/
RegisterTerminalSessionController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RegisterTerminalSessionController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:21
* @route '/terminal/sessions'
*/
const RegisterTerminalSessionControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RegisterTerminalSessionController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:21
* @route '/terminal/sessions'
*/
RegisterTerminalSessionControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RegisterTerminalSessionController.url(options),
    method: 'post',
})

RegisterTerminalSessionController.form = RegisterTerminalSessionControllerForm

export default RegisterTerminalSessionController