<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\ScrapeController;
use Illuminate\Support\Facades\Route;

Route::controller(ScrapeController::class)->group(function (): void {
    Route::post('scrape', 'store')->name('scrape.store');
    Route::get('scrape/{scrape}', 'show')->name('scrape.show');
});

Route::controller(BookController::class)->group(function (): void {
    Route::get('books', 'index')->name('books.index');
    Route::get('books/{book}', 'show')->whereNumber('book')->name('books.show');
    Route::get('books/{book}/price-history', 'priceHistory')->whereNumber('book')->name('books.price-history');
});
