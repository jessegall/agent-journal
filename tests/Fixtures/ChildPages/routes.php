<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('records/{record}', 'RecordsController@record');
Route::get('records/{record}/{tab}', 'RecordsController@record');
Route::get('settings/{section}', 'SettingsController@section');
Route::get('records/{record}/history', 'RecordHistoryController');
