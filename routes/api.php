<?php

use App\Http\Controllers\ChatsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Tinder;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\AdoptionController;

Route::group(['middleware'=>'guest'], function () {
    Route::post('/register',[UserController::class,'Register']);
    Route::post('/login',[UserController::class,'login']);
    Route::post('/verify',[UserController::class,'verification']);
    Route::post('/resend',[EmailController::class,'resend']);
    Route::post('/send',[EmailController::class,'send']);
    Route::post('/setPassword',[UserController::class,'SetPassword']);
});


Route::group(['middleware'=>'auth:api'], function () {
    Route::group(['middleware' => 'verified'], function () {
        Route::get('/userProfile', [UserController::class,'profile']);
        Route::put('/userName', [UserController::class, 'updateName']);
        Route::put('/userPass', [UserController::class, 'updatePassword']);
        Route::put('/userPhone', [UserController::class, 'updatePhone']);
        Route::get('/logout', [UserController::class, 'logout']);
        Route::get('/userDelete', [UserController::class, 'drop']);

        Route::get('/getPet',[PetController::class,'getPets']);
        Route::post('/addPet',[PetController::class,'AddPet']);
        Route::put('/updateOwner',[PetController::class,'updateOwner']);
        Route::put('/updateName',[PetController::class,'updateName']);
        Route::put('/updatePdf',[PetController::class,'updatePdf']);
        Route::put('/updateImage',[PetController::class,'updateImage']);
        Route::post('/removePet/{id?}',[PetController::class,'removePet']);

        Route::get('/location/{location?}', [LocationController::class, 'getLocation']);
        Route::get('/getcomment/{id?}', [LocationController::class, 'getComment']);
        Route::post('/postcomment',[LocationController::class,'postComment']);

        Route::get('/adoption',[AdoptionController::class,'ShowAdoption']);
        Route::post('/addAdoption',[AdoptionController::class,'addAdoption']);
        Route::post('/like',[AdoptionController::class,'interested']);

        Route::get('/my-adoption-dogs', [AdoptionController::class,'fetchAdoptionSummary']);
        Route::get('/interested-users', [AdoptionController::class,'userData']);
        Route::get('/dogs-im-interested-in', [AdoptionController::class,'dog']);
        Route::delete('/interested-adoptions/{id}', [AdoptionController::class, 'deleteInterestedAdoption']);
        Route::delete('/adoptions/{id}', [AdoptionController::class, 'deleteAdoption']);


        Route::post('/OpenToMate', [Tinder::class, 'OpenToMate']);
        Route::get('/Mates/{id?}', [Tinder::class, 'index']);
        Route::post('/Like', [Tinder::class, 'like']);
        Route::get('/matches/{id}', [Tinder::class, 'getMatchesWithOwnerInfo']);

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/checkout', [OrderController::class, 'store']);


        Route::post('/messages', [ChatsController::class, 'sendMessage']);
        Route::get('/messages/{userId}', [ChatsController::class, 'getMessages']);




    });
});
