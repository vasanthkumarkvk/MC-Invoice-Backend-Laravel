<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\InvoiceController;  
use App\Http\Controllers\Admin\VendorController;  
use App\Http\Controllers\Admin\PurchaseController;  
use App\Http\Controllers\Admin\QuotationController;  
use App\Http\Controllers\Admin\InvoicePrefixController;  
use App\Http\Controllers\HsnController;



// Public routes
Route::post('/request-otp', [AuthController::class, 'requestOtp']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']); 
Route::get('/hsn/search', [HsnController::class, 'search']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/complete-profile', [AuthController::class, 'completeProfile']);
    Route::post('/set-password', [AuthController::class, 'setPassword']);
    Route::post('/update-profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/add-user', [AuthController::class, 'addUser']);
});


// Admin API-Riute
Route::middleware('auth:sanctum')->group(function () {


  Route::prefix('admin')->group(function () {
       Route::post('customers/check-unique', [CustomerController::class, 'checkUnique']);
   
       // Quotation routes
       Route::post('quotations/check-number', [QuotationController::class, 'checkQuotationNumber']);
       Route::patch('quotations/{id}/status', [QuotationController::class, 'updateStatus']);
       Route::post('quotations/{id}/convert-to-invoice', [QuotationController::class, 'convertToInvoice']);
   
         // Product routes
       Route::post('products/check-unique', [ProductController::class, 'checkUnique']);
// 🚨 'admin/' nu munnadi podaadhinga, 'vendors/verify-gstin' nu mattum podunga
     
  Route::post('vendors/verify-gstin', [VendorController::class, 'verifyGstin']);

       // Vendors
      
       Route::post('vendors/check-unique', [VendorController::class, 'checkUnique']);
       // Purchases (add stock)

       Route::get('/quotations/proformas', [QuotationController::class, 'getProformas']);

       Route::post('/quotations/{id}/convert-to-proforma', [QuotationController::class, 'convertToProforma']);
       
           // Invoice routes (same style)
       Route::post('invoices/check-number', [InvoiceController::class, 'checkInvoiceNumber']);
       Route::patch('invoices/{id}/status', [InvoiceController::class, 'updateStatus']);
       Route::apiResource('invoices', InvoiceController::class);
       Route::apiResource('quotations', QuotationController::class); 
       Route::apiResource('invoice-prefixes',InvoicePrefixController::class);
       Route::apiResource('purchases', PurchaseController::class);
       Route::apiResource('vendors', VendorController::class);
       Route::apiResource('products', ProductController::class);
       Route::apiResource('customers', CustomerController::class);
       Route::apiResource('customers-tester', CustomerController::class);


});





});