<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('register',[AuthController::class,'register']);
Route::post('login',[AuthController::class,'login']);
//dak middleware auth:sanctum ban logout kert
Route::post('logout',[AuthController::class,'logout'])->middleware('auth:sanctum');
Route::post('user/update',[AuthController::class,'update'])->middleware('auth:sanctum');


//create methos poat
//category
Route::get('categories',[CategoryController::class,'index']);
Route::post('category',[CategoryController::class,'store']);
Route::put('category/{id}',[CategoryController::class,'update']);
Route::delete('category/{id}',[CategoryController::class,'destroy']);


//product
Route::post('product',[ProductController::class,'store']);
Route::get('products',[ProductController::class,'index']);
//get products by category
Route::get('product-cate/{id}',[ProductController::class,'getProductByCate']);
//search products
Route::get('product-search',[ProductController::class,'search']);


//carts
Route::post('cart',[CartController::class,'addToCart'])->middleware('auth:sanctum');
Route::get('viewCart',[CartController::class,'viewCart'])->middleware('auth:sanctum');
Route::post('remove-cart-item/{proId}',[CartController::class,'removeFromCart'])->middleware('auth:sanctum');
Route::post('cart/clear',[CartController::class,'clearCart'])->middleware('auth:sanctum');








