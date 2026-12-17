<?php

use App\Http\Controllers\DisplayController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HostController;
use App\Http\Middleware\EnsureHost;
use App\Http\Middleware\UseGameInUrls;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'home'])->name('home');
Route::post('/', [GameController::class, 'find'])->middleware('throttle:30,1')->name('find');
Route::post('/new', [GameController::class, 'store'])->middleware('throttle:10,1')->name('games.store');
Route::redirect('/join', '/');

Route::prefix('g/{game}')->middleware(UseGameInUrls::class)->scopeBindings()->group(function () {
    Route::get('/', [GuestController::class, 'showJoin'])->name('join');
    Route::post('/', [GuestController::class, 'join'])->middleware('throttle:20,1');
    Route::get('/me', [GuestController::class, 'me'])->name('me');
    Route::post('/vote', [GuestController::class, 'vote'])->middleware('throttle:30,1')->name('vote');

    Route::get('/display', [DisplayController::class, 'show'])->name('display');
    Route::get('/api/state', [DisplayController::class, 'state'])->name('state');
    Route::get('/qr.svg', [DisplayController::class, 'qr'])->name('qr');

    Route::prefix('host')->name('host')->middleware(EnsureHost::class)->controller(HostController::class)->group(function () {
        Route::get('/', 'show');
        Route::patch('/settings', 'settings')->name('.settings');
        Route::post('/players', 'addPlayer')->name('.players.store');
        Route::patch('/players/{player}/name', 'renamePlayer')->name('.players.rename');
        Route::patch('/players/{player}/number', 'setNumber')->name('.players.number');
        Route::delete('/players/{player}', 'removePlayer')->name('.players.destroy');
        Route::post('/draw', 'draw')->name('.draw');
        Route::post('/start', 'start')->name('.start');
        Route::post('/open', 'open')->name('.open');
        Route::post('/steal/{gift}', 'steal')->name('.steal');
        Route::post('/final-swap', 'finalSwap')->name('.final-swap');
        Route::patch('/gifts/{gift}', 'renameGift')->name('.gifts.rename');
        Route::post('/undo', 'undo')->name('.undo');
        Route::post('/reset', 'reset')->name('.reset');
        Route::post('/word-cloud', 'wordCloud')->name('.word-cloud');
        Route::post('/numbers', 'numbers')->name('.numbers');
        Route::post('/poll', 'ask')->name('.poll.store');
        Route::post('/poll/display', 'showPollResults')->name('.poll.display');
        Route::delete('/poll', 'removePoll')->name('.poll.destroy');
        Route::get('/poll/answers', 'answers')->name('.poll.answers');
        Route::patch('/poll/answers', 'editAnswers')->name('.poll.answers.update');
        Route::delete('/poll/answers', 'removeAnswers')->name('.poll.answers.destroy');
    });
});
