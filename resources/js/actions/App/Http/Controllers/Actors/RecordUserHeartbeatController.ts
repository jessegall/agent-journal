import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
const RecordUserHeartbeatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordUserHeartbeatController.url(options),
    method: 'post',
})

RecordUserHeartbeatController.definition = {
    methods: ["post"],
    url: '/presence/heartbeat',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
RecordUserHeartbeatController.url = (options?: RouteQueryOptions) => {
    return RecordUserHeartbeatController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
RecordUserHeartbeatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordUserHeartbeatController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
const RecordUserHeartbeatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordUserHeartbeatController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
RecordUserHeartbeatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordUserHeartbeatController.url(options),
    method: 'post',
})

RecordUserHeartbeatController.form = RecordUserHeartbeatControllerForm

export default RecordUserHeartbeatController