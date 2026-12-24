<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use UAMSWeb\Aether\FilteredList\Http\Controllers\ColumnsController;

// The columns of a table entry and their default roles, which the column roles field lists
Route::get('filtered-list/tables/{table}/columns', ColumnsController::class)->name('filtered-list.columns');
