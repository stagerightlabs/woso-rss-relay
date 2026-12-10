<?php

declare(strict_types=1);

use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UpdateFeedController;
use Illuminate\Support\Facades\Route;

// Production traffic is filtered at the Cloudflare edge by the "Relay Allowlist"
// WAF custom rule in the stagerightlabs.com zone. It only lets GET and HEAD
// requests through to /, /about, /feed/*, /build/*, /images/*, /favicon.ico,
// /robots.txt and /up. Any new top-level path must also be added to that rule,
// or production will answer it with a Cloudflare 403 while it works locally.
Route::get('/', HomeController::class)->name('home');
Route::view('about', 'about')->name('about');
Route::get('feed/updates', UpdateFeedController::class)->name('updates');
Route::get('feed/{site}', FeedController::class)->name('feed');
