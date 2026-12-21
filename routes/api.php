<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use app\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderCustomerController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderSupplierController;
use App\Http\Controllers\ProductTransaction;
use App\Http\Controllers\OrderCustomerTransactionController;
use App\Http\Controllers\OrderSupplierTransactionController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShopTypeController;
use App\Http\Controllers\ShopOrderTransactionController;
use App\Http\Controllers\ShopOrderController;
use App\Http\Controllers\BranchStockTransactionController;
use App\Http\Controllers\MarkUpProductController;
use App\Http\Controllers\ExpensesController;
use App\Http\Controllers\ExpensesTypeController;
use App\Http\Controllers\ExpensesCategoryController;
use App\Http\Controllers\ModeOfPaymentController;
use App\Http\Controllers\PaymentTypeController;
use App\Http\Controllers\CustomerTypeController;
use App\Http\Controllers\StockOrderController;
use App\Http\Controllers\ProductSupplierController;
use App\Http\Controllers\ModeOfPaymentPoController;
use App\Http\Controllers\PaymentTermController;
use App\Http\Controllers\PaymentTypePoController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\CreditCardPaymentController;
use App\Http\Controllers\InstallmentPaymentTransactionController;
use App\Http\Controllers\InstallmentPaymentController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanTransactionController;
use App\Http\Controllers\CreditCardDueController;
use App\Http\Controllers\CreditCardPayController;
use App\Http\Controllers\CreditCardInstallmentDtailsController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SpoilageController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\DeliveryCustomerController;
use App\Http\Controllers\CustomerUpdateController;
use App\Http\Controllers\OutOfStockUpdateController;
use App\Http\Controllers\ReturnToSellerController;
use App\Http\Controllers\SalesRepController;
use App\Http\Controllers\DashBoardController;
use App\Http\Controllers\DailySessionController;
use App\Http\Controllers\ProductSoldDailyController;
use App\Http\Controllers\ExpenseCategoryV2Controller;
use App\Http\Controllers\ExpenseV2Controller;
use App\Http\Controllers\ExpenseTransactionController;
use App\Http\Controllers\BalanceTransactionController;
use App\Http\Controllers\BalanceTypeController;
use App\Http\Controllers\ExpenseTypeV2Controller;
use App\Http\Controllers\ChartOfAccountsController;
use App\Http\Controllers\OutOfStockHistoryController;
use App\Http\Controllers\CheckListController;
use App\Http\Controllers\CheckListTransactionController;
use App\Http\Controllers\CheckListHistoryController;
use App\Http\Controllers\VipCustomerController;
use App\Http\Controllers\VipCustomerTransactionController;
use App\Http\Controllers\VipCustomerNoteController;
use App\Http\Controllers\VipProductController;
use App\Http\Controllers\VipProductTransactionController;
use App\Http\Controllers\VipProductNoteController;
use App\Http\Controllers\PrintingTransactionController;
use App\Http\Controllers\PrintingTransactionCommentController;
use App\Http\Controllers\DatabaseExportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryCountController;

Route::get('/database/export', DatabaseExportController::class)
    ->middleware(['auth:sanctum', 'canExportDatabase', 'throttle:2,1']);

Route::prefix('inventory')->group(function () {
    Route::get('/summary', [InventoryController::class, 'summary']);
    Route::get('/balances', [InventoryController::class, 'balances']);
    Route::get('/movements', [InventoryController::class, 'movements']);
    Route::get('/counts', [InventoryCountController::class, 'index']);
    Route::post('/counts', [InventoryCountController::class, 'store']);
    Route::get('/counts/{inventoryCount}', [InventoryCountController::class, 'show']);
    Route::put('/counts/{inventoryCount}/items/{item}', [InventoryCountController::class, 'updateItem']);
    Route::post('/counts/{inventoryCount}/complete', [InventoryCountController::class, 'complete']);
    Route::post('/counts/{inventoryCount}/cancel', [InventoryCountController::class, 'cancel']);
});

Route::get('printingTransaction/fetchByShopOrderTransactionId/{id}', [PrintingTransactionController::class, 'fetchByShopOrderTransactionId'])->whereNumber('id');
Route::apiResource('printingTransaction', PrintingTransactionController::class);
Route::apiResource('printingTransactionComment', PrintingTransactionCommentController::class);










// Route::middleware('auth:sanctum')->group(function () {
// Route::post('/register', [AuthController::class, 'register']);
// });



Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
Route::middleware('auth:sanctum')->put('/change-password', [AuthController::class, 'changePassword']);

Route::middleware('accounting.integration')->post(
    '/integrations/accounting/customer-order-refund-candidates',
    [ShopOrderTransactionController::class, 'fetchAccountingRefundCandidates']
);

// Route::middleware('auth:sanctum')->group(function () {
//    Route::post('logout', [AuthController::class, 'logout']);
// });

Route::middleware('auth:sanctum', 'isAPIAdmin')->group(function () {
   Route::get('/checkingAuthenticated', function (){
    return response()->json(['message'=>'You are in', 'status'=>200], 200);
   });
});

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'isAPIAdmin'])->group(function () {
    Route::get('/register', [AuthController::class, 'fetchUserList']);
    Route::delete('/register/{user}', [AuthController::class, 'destroy']);
});
Route::get('/register/fetchUserList', [AuthController::class, 'fetchUserList']);

Route::name('api.')->group(function () {
    Route::resource('/userProfiles', 'App\Http\Controllers\UserProfileController');
});
Route::resource('/categories', 'App\Http\Controllers\CategoryController');
Route::resource('/customerTypes', 'App\Http\Controllers\CustomerTypeController');

Route::resource('/customerUpdate', 'App\Http\Controllers\CustomerUpdateController');
Route::get('/salesRep/fetchRequests', [SalesRepController::class, 'fetchRequests']);
Route::resource('/salesRep', 'App\Http\Controllers\SalesRepController'); 


Route::get('/products/fetchProductMonthlySales', [ProductController::class, 'fetchProductMonthlySales']);
Route::match(['put', 'patch'], '/products/updateV2/{product}', [ProductController::class, 'updateV2']);
Route::get('/products/fetchProducts', [ProductController::class, 'fetchProducts']);
Route::get('/products/fetchStockWarnings', [ProductController::class, 'fetchStockWarnings']);
Route::get('/products/fetchStocks', [ProductController::class, 'fetchStocks']);
Route::get('/products/fetchProductListExpiration/{id?}', [ProductController::class, 'fetchProductListExpiration']);
Route::get('/products/fetchOutOfStock/{id?}', [ProductController::class, 'fetchOutOfStock']);
Route::resource('/products', 'App\Http\Controllers\ProductController');
Route::post('/products/searchProductByName', [ProductController::class, 'searchProductByName']);
Route::get('/products/fetchProductByCategoryId/{id}', [ProductController::class, 'fetchProductByCategoryId']);
Route::get('/products/fetchProductByCategoryIdV2/{id}', [ProductController::class, 'fetchProductByCategoryIdV2']);
Route::get('/products/fetchProductValue/{id}', [ProductController::class, 'fetchProductValue']);
Route::get('/products/fetchProductListV2/{id}', [ProductController::class, 'fetchProductListV2']);
Route::get('/products/fetchProductEnabled/{id}', [ProductController::class, 'fetchProductEnabled']);

Route::get('/products/fetchProductToNotify/{id}', [ProductController::class, 'fetchProductToNotify']);
Route::post('/products/getUnsoldProducts', [ProductController::class, 'getUnsoldProducts']);
Route::post('/products/fetchPendingProduct', [ProductController::class, 'fetchPendingProduct']);
Route::post('/products/fetchPendingPickupProduct', [ProductController::class, 'fetchPendingPickupProduct']);
Route::post('/products/fetchCombinedPendingPickupProduct', [ProductController::class, 'fetchCombinedPendingPickupProduct']);


Route::get('/products/fetchProductListNote/{id}', [ProductController::class, 'fetchProductListNote']);
Route::get('/products/fetchOrderSupplierExpirationList/{id}', [ProductController::class, 'fetchOrderSupplierExpirationList']);
Route::post('/products/testController', [ProductController::class, 'testController']);

Route::resource('/spoilage', 'App\Http\Controllers\SpoilageController');
Route::get('/spoilage/fetchById/{id}', [SpoilageController::class, 'fetchById']);
Route::get('/spoilage/fetchSpoilageToday/{id}', [SpoilageController::class, 'fetchSpoilageToday']);
Route::post('/spoilage/fetchSpoilageReport', [SpoilageController::class, 'fetchSpoilageReport']);
Route::get('/spoilage/fetchSpoilageReportByDate/{id}', [SpoilageController::class, 'fetchSpoilageReportByDate']);

Route::resource('/rts', 'App\Http\Controllers\ReturnToSellerController');
Route::get('/rts/fetchById/{id}', [ReturnToSellerController::class, 'fetchById']);


Route::resource('/discount', 'App\Http\Controllers\DiscountController');
Route::post('/discount/fetchDiscountReport', [DiscountController::class, 'fetchDiscountReport']);
Route::post('/discount/fetchDiscountLossReport', [DiscountController::class, 'fetchDiscountLossReport']);



Route::resource('/outOfStockUpdate', 'App\Http\Controllers\OutOfStockUpdateController');
Route::get('/outOfStockUpdate/fetchCustomerToNotify/{id}', [OutOfStockUpdateController::class, 'fetchCustomerToNotify']);


Route::get('/products/fetchByStockWarning/{id}', [ProductController::class, 'fetchByStockWarning']);
Route::get('/products/fetchStockWarningPerSupplier/{id}', [ProductController::class, 'fetchStockWarningPerSupplier']);
Route::get('/products/fetchStockPerSupplier/{id}', [ProductController::class, 'fetchStockPerSupplier']);
Route::get('/products/fetchNoStockWarning/{id}', [ProductController::class, 'fetchNoStockWarning']);
Route::get('/products/fetchProductListDisabled/{id}', [ProductController::class, 'fetchProductListDisabled']);
Route::get('/products/fetchModifiedStockDaily/{id}', [ProductController::class, 'fetchModifiedStockDaily']);
Route::post('/products/fetchModifiedReportList', [ProductController::class, 'fetchModifiedReportList']);
Route::get('/products/fetchById/{id}', [ProductController::class, 'fetchById']);
Route::resource('/productTransactions', 'App\Http\Controllers\ProductTransaction');
Route::get('/productTransactions/fetchProductTransactionList/{id}', [ProductTransaction::class, 'fetchProductTransactionList']);
Route::resource('/brands', 'App\Http\Controllers\BrandController');
Route::resource('/emails', 'App\Http\Controllers\EmailController');
Route::resource('/customers', 'App\Http\Controllers\CustomerController');
Route::post('/v2/customers/customerLastOrderList', [CustomerController::class, 'customerLastOrderListV2']);
Route::post('/v2/customers/customerLastOrderListDisabled', [CustomerController::class, 'customerLastOrderListDisabledV2']);
Route::post('/v2/customers/customerConvoList', [CustomerController::class, 'customerConvoListV2']);
Route::post('/customers/customerLastOrderList/{id}', [CustomerController::class, 'customerLastOrderList']);
Route::post('/customers/customerBacklogList/{id}', [CustomerController::class, 'customerBacklogList']);
Route::post('/customers/customerConvoList/{id}', [CustomerController::class, 'customerConvoList']);
Route::post('/customers/customerReorder/{id}', [CustomerController::class, 'customerReorder']);
Route::post('/customers/customerReorderV2', [CustomerController::class, 'customerReorderV2']);
Route::post('/customers/customerLastOrderAllListV2', [CustomerController::class, 'customerLastOrderAllListV2']);
Route::post('/customers/searchVipCustomerList', [CustomerController::class, 'searchVipCustomerList']);


Route::resource('/checkList', 'App\Http\Controllers\CheckListController');
Route::post('/customers/fetchCustomerByDate', [CustomerController::class, 'fetchCustomerByDate']);

Route::patch('/checkListTransaction/rejectPending', [CheckListTransactionController::class, 'rejectPending']);
Route::resource('/checkListTransaction', 'App\Http\Controllers\CheckListTransactionController');
Route::post('/checkListTransaction/fetchCheckListByDate', [CheckListTransactionController::class, 'fetchCheckListByDate']);
Route::resource('/checkListHistory', 'App\Http\Controllers\CheckListHistoryController');
Route::get('/checkListHistory/fetchByCheckListTransactionId/{id}', [CheckListHistoryController::class, 'fetchByCheckListTransactionId']);

Route::resource('/vipCustomer', 'App\Http\Controllers\VipCustomerController');
Route::resource('/vipCustomerTransaction', 'App\Http\Controllers\VipCustomerTransactionController');
Route::get('/vipCustomerTransaction/fetchVipTransactionByVipId/{id}', [VipCustomerTransactionController::class, 'fetchVipTransactionByVipId']);
Route::get('/vipCustomerTransaction/fetchVipCustomerLastOrder/{id}', [VipCustomerTransactionController::class, 'fetchVipCustomerLastOrder']);
Route::get('/vipCustomerTransaction/fetchVIPCustomerDebt/{id}', [VipCustomerTransactionController::class, 'fetchVIPCustomerDebt']);
Route::get('/vipCustomerTransaction/fetchVIPCustomerMonthlyPaid/{id}', [VipCustomerTransactionController::class, 'fetchVIPCustomerMonthlyPaid']);
Route::get('/vipCustomerNote/getAll', [VipCustomerNoteController::class, 'getAll']);
Route::resource('/vipCustomerNote', 'App\Http\Controllers\VipCustomerNoteController');

Route::resource('/vipProduct', 'App\Http\Controllers\VipProductController');
Route::resource('/vipProductTransaction', 'App\Http\Controllers\VipProductTransactionController');
Route::get('/vipProductTransaction/fetchVipTransactionByVipId/{id}', [VipProductTransactionController::class, 'fetchVipTransactionByVipId']);
Route::get('/vipProductTransaction/fetchVipProductLastOrder/{id}', [VipProductTransactionController::class, 'fetchVipProductLastOrder']);
Route::get('/vipProductTransaction/fetchVIPProductMonthlySold/{id}', [VipProductTransactionController::class, 'fetchVIPProductMonthlySold']);
Route::get('/vipProductNote/getAll', [VipProductNoteController::class, 'getAll']);
Route::resource('/vipProductNote', 'App\Http\Controllers\VipProductNoteController');


Route::get('/customers/fetchCustomerEnabled/{date}', [CustomerController::class, 'fetchCustomerEnabled']);
Route::get('/customers/fetchCustomerTransactionList/{id}', [CustomerController::class, 'fetchCustomerTransactionList']);
Route::post('/customers/fetchCustomerAds', [CustomerController::class, 'fetchCustomerAds']);
Route::get('/customers/fetchCustomerToDelete/{id}', [CustomerController::class, 'fetchCustomerToDelete']);
Route::post('/customers/fetchCustomerTransactionListByDate', [CustomerController::class, 'fetchCustomerTransactionListByDate']);
Route::post('/customers/updateAndDeleteCustomer', [CustomerController::class, 'updateAndDeleteCustomer']);


Route::get('/customers/fetchAllCustomer/{id}', [CustomerController::class, 'fetchAllCustomer']);
Route::post('/customers/fetchCustomerTransaction', [CustomerController::class, 'fetchCustomerTransaction']);
Route::post('/customers/fetchCustomerTransactionV2', [CustomerController::class, 'fetchCustomerTransactionV2']);
Route::post('/customers/fetchCustomerSalesHistory/{id}', [CustomerController::class, 'fetchCustomerSalesHistory']);
Route::post('/customers/fetchCustomerProduct', [CustomerController::class, 'fetchCustomerProduct']);

Route::resource('/suppliers', 'App\Http\Controllers\SupplierController');
Route::get('/suppliers/fetchSupplierProduct/{id}', [SupplierController::class, 'fetchSupplierProduct']);

Route::resource('/branchStock', 'App\Http\Controllers\BranchStockController');

Route::resource('/orderSupplierTransaction', 'App\Http\Controllers\OrderSupplierTransactionController');
Route::get('/orderSupplierTransaction/fetchByOrderSupplierTransactionId/{id}', [OrderSupplierTransactionController::class, 'fetchByOrderSupplierTransactionId']);
Route::put('/orderSupplierTransaction/setToCompleteTransaction/{id}', [OrderSupplierTransactionController::class, 'setToCompleteTransaction']);
Route::put('/orderSupplierTransaction/updateReceivedOrder/{id}', [OrderSupplierTransactionController::class, 'updateReceivedOrder']);

Route::put('/orderSupplierTransaction/setToCancelTransaction/{id}', [OrderSupplierTransactionController::class, 'setToCancelTransaction']);
Route::post('/orderSupplierTransaction/orderSupplierApproval', [OrderSupplierTransactionController::class, 'orderSupplierApproval']);
Route::post('/orderSupplierTransaction/updateDateOrderSupplier', [OrderSupplierTransactionController::class, 'updateDateOrderSupplier']);
Route::put('/orderSupplierTransaction/setToCompletePaymentTransaction/{id}', [OrderSupplierTransactionController::class, 'setToCompletePaymentTransaction']);
Route::put('/orderSupplierTransaction/updateCentralAccountingPaymentStatus/{id}', [OrderSupplierTransactionController::class, 'updateCentralAccountingPaymentStatus']);
Route::get('/orderSupplierTransaction/fetchOrderSupplierByDate/{id}', [OrderSupplierTransactionController::class, 'fetchOrderSupplierByDate']);
Route::get('/orderSupplierTransaction/fetchOrderSupplierByDateV2/{id}', [OrderSupplierTransactionController::class, 'fetchOrderSupplierByDateV2']);
Route::post('/orderSupplierTransaction/fetchPendingOrderSupplier', [OrderSupplierTransactionController::class, 'fetchPendingOrderSupplier']);
Route::post('/orderSupplierTransaction/fetchPendingApproval', [OrderSupplierTransactionController::class, 'fetchPendingApproval']);
Route::post('/orderSupplierTransaction/fetchPendingPOSupplier', [OrderSupplierTransactionController::class, 'fetchPendingPOSupplier']);
Route::post('/orderSupplierTransaction/fetchAllOrderSupplier', [OrderSupplierTransactionController::class, 'fetchAllOrderSupplier']);


Route::post('/orderSupplierTransaction/fetchOrderSupplierReport', [OrderSupplierTransactionController::class, 'fetchOrderSupplierReport']);
Route::post('/orderSupplierTransaction/setSendtoSupplierStatus', [OrderSupplierTransactionController::class, 'setSendtoSupplierStatus']);


Route::resource('/orderSuppliers', 'App\Http\Controllers\OrderSupplierController');
Route::get('/orderSuppliers/fetchOrderByTransactionId/{id}', [OrderSupplierController::class, 'fetchOrderByTransactionId']);
Route::get('/orderSuppliers/fetchOrderBySupplierId/{id}', [OrderSupplierController::class, 'fetchOrderBySupplierId']);
Route::get('/orderSuppliers/fetchOrderByProductId/{id}', [OrderSupplierController::class, 'fetchOrderByProductId']);
Route::get('/orderSuppliers/priceHistory/{productId}', [OrderSupplierController::class, 'fetchPriceHistoryByProductId']);
Route::post('/orderSuppliers/setToActiveExpiration', [OrderSupplierController::class, 'setToActiveExpiration']);
Route::post('/orderSuppliers/saveAutoPo', [OrderSupplierController::class, 'saveAutoPo']);
Route::get('/orderSuppliers/fetchApprovalPO/{id}', [OrderSupplierController::class, 'fetchApprovalPO']);
Route::get('/orderSuppliers/fetchApprovalPOBranch/{id}', [OrderSupplierController::class, 'fetchApprovalPOBranch']);
Route::post('/orderSuppliers/fetchApprovalPOByDateRanges/{id}', [OrderSupplierController::class, 'fetchApprovalPOByDateRanges']);
Route::post('/orderSuppliers/fetchApprovalPOBranchByDateRanges/{id}', [OrderSupplierController::class, 'fetchApprovalPOBranchByDateRanges']);

Route::get('/markUpPrice/indexLimit100', [MarkUpProductController::class, 'indexLimit100']);
Route::get('/markUpPrice/catalog', [MarkUpProductController::class, 'catalog']);
Route::get('/markUpPrice/productsWithoutMarkup', [MarkUpProductController::class, 'productsWithoutMarkup']);
Route::get('/markUpPrice/supplierPriceChanges', [MarkUpProductController::class, 'supplierPriceChanges']);
Route::get('/markUpPrice/salesAvailability', [MarkUpProductController::class, 'salesAvailability']);
Route::post('/markUpPrice/replace', [MarkUpProductController::class, 'replaceMarkUp']);
Route::resource('/markUpPrice', 'App\Http\Controllers\MarkUpProductController');
Route::post('/markUpPrice/saveMarkUp', [MarkUpProductController::class, 'saveMarkUp']);
Route::get('/markUpPrice/fetchMarkUpBySupplierId/{id}', [MarkUpProductController::class, 'fetchMarkUpBySupplierId']);
Route::get('/markUpPrice/fetchMarkUpShoporder/{id}', [MarkUpProductController::class, 'fetchMarkUpShoporder']);
Route::get('/markUpPrice/fetchMarkupByProductId/{id}', [MarkUpProductController::class, 'fetchMarkupByProductId']);




Route::resource('/orderCustomers', 'App\Http\Controllers\OrderCustomerController');
Route::get('/orderCustomers/fetchOrderByTransactionId/{id}', [OrderCustomerController::class, 'fetchOrderByTransactionId']);
Route::get('/orderCustomers/fetchOrderByProductId/{id}', [OrderCustomerController::class, 'fetchOrderByProductId']);
Route::post('/orderCustomers/saveCustomerTransaction', [OrderCustomerController::class, 'saveCustomerTransaction']);
// Route::post('/orderCustomers/saveCustomerTransaction', 'OrderCustomerController@request');


Route::resource('/orderCustomerTransaction', 'App\Http\Controllers\OrderCustomerTransactionController');
Route::get('/orderCustomerTransaction/fetchCustomerOrderTransaction/{id}', [OrderCustomerTransactionController::class, 'fetchCustomerOrderTransaction']);
Route::get('/orderCustomerTransaction/fetchOrderByTransactionId/{id}', [OrderCustomerTransactionController::class, 'fetchOrderByTransactionId']);
Route::get('/orderCustomerTransaction/fetchByOrderSupplierTransactionId/{id}', [OrderCustomerTransactionController::class, 'fetchByOrderSupplierTransactionId']);
Route::put('/orderCustomerTransaction/setToCompleteTransaction/{id}', [OrderCustomerTransactionController::class, 'setToCompleteTransaction']);

Route::resource('/warehouse', 'App\Http\Controllers\WarehouseController');
Route::get('/warehouse/fetchWarehouseStock/{id}', [WarehouseController::class, 'fetchWarehouseStock']);

Route::resource('/shop', 'App\Http\Controllers\ShopController');
Route::get('/environment/database', [ShopController::class, 'fetchDatabaseEnvironment']);
Route::get('/shop/fetchShopList/{id}', [ShopController::class, 'fetchShopList']);
Route::get('/shop/fetchShopActive/{id}', [ShopController::class, 'fetchShopActive']);
Route::get('/shop/fetchCurrentShop/{id}', [ShopController::class, 'fetchCurrentShop']);
Route::get('/shop/fetchShopCurrent/{id}', [ShopController::class, 'fetchShopCurrent']);
Route::get('/shop/fetcOnlineShopList/{id}', [ShopController::class, 'fetcOnlineShopList']);
Route::get('/shop/fetchPhysicalStoreList/{id}', [ShopController::class, 'fetchPhysicalStoreList']);
Route::get('/shop/fetchOnlineOrderList/{id}', [ShopController::class, 'fetchOnlineOrderList']);
Route::post('/shop/sendReport', [ShopController::class, 'sendReport']);
Route::get('/shop/test/{id}', [ShopController::class, 'test']);

Route::resource('/shopOrderTransaction', 'App\Http\Controllers\ShopOrderTransactionController');
Route::get('/shopOrderTransaction/fetchShopOrderTransactionList/{id}', [ShopOrderTransactionController::class, 'fetchShopOrderTransactionList']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionListReportByDate', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListReportByDate']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionListReportByDateV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListReportByDateV2']);
Route::post('/shopOrderTransaction/fetchOnlineShopMonthlySalesForecast', [ShopOrderTransactionController::class, 'fetchOnlineShopMonthlySalesForecast']);
Route::post('/shopOrderTransaction/fetchSalesList', [ShopOrderTransactionController::class, 'fetchSalesList']);
Route::post('/shopOrderTransaction/fetchSalesListV2', [ShopOrderTransactionController::class, 'fetchSalesListV2']);
Route::post('/shopOrderTransaction/fetchEmployeePrepare', [ShopOrderTransactionController::class, 'fetchEmployeePrepare']);
Route::post('/shopOrderTransaction/fetchEmployeeDispatcher', [ShopOrderTransactionController::class, 'fetchEmployeeDispatcher']);
Route::post('/shopOrderTransaction/fetchEmployeeChecker', [ShopOrderTransactionController::class, 'fetchEmployeeChecker']);
Route::post('/shopOrderTransaction/fetchEmployeeSales', [ShopOrderTransactionController::class, 'fetchEmployeeSales']);



Route::post('/shopOrderTransaction/fetchSortedCustomerReport', [ShopOrderTransactionController::class, 'fetchSortedCustomerReport']);
Route::post('/shopOrderTransaction/fetchMonthlyCustomerSalesComparison', [ShopOrderTransactionController::class, 'fetchMonthlyCustomerSalesComparison']);

Route::resource('/outOfStockHistory', 'App\Http\Controllers\OutOfStockHistoryController');
Route::get('/outOfStockHistory/fetchOOSbyProductId/{id}', [OutOfStockHistoryController::class, 'fetchOOSbyProductId']);


//Route::get('/dashboard/submitStartOfDay/{id}', [DashBoardController::class, 'submitStartOfDay']);
Route::post('/dashboard/submitStartOfDay/{id}', [DashBoardController::class, 'submitStartOfDay']);
Route::post('/dashboard/submitExportPriceList/{id}', [DashBoardController::class, 'submitExportPriceList']);
Route::resource('/dashboard', 'App\Http\Controllers\DashBoardController');
Route::resource('/dailySession', 'App\Http\Controllers\DailySessionController');
Route::get('/dailySession/fetchDailySessionByDate/{id}', [DailySessionController::class, 'fetchDailySessionByDate']);
Route::get('/dailySession/fetchDailySession/{id}', [DailySessionController::class, 'fetchDailySession']);

Route::resource('/productSoldDaily', 'App\Http\Controllers\ProductSoldDailyController');
Route::get('/productSoldDaily/fetchProductSoldListByDate/{id}', [ProductSoldDailyController::class, 'fetchProductSoldListByDate']);
Route::post('/productSoldDaily/updateMultiple', [ProductSoldDailyController::class, 'updateMultiple']);


Route::get('/shopOrderTransaction/fetchCustomerDetails/{id}', [ShopOrderTransactionController::class, 'fetchCustomerDetails']);
Route::post('/shopOrderTransaction/fetchSalesByCategory', [ShopOrderTransactionController::class, 'fetchSalesByCategory']);
Route::post('/shopOrderTransaction/pickUpAndCustomerUpdate', [ShopOrderTransactionController::class, 'pickUpAndCustomerUpdate']);
Route::post('/shopOrderTransaction/fetchSortedProductReport', [ShopOrderTransactionController::class, 'fetchSortedProductReport']);
Route::post('/shopOrderTransaction/fetchMonthlyProductSalesComparison', [ShopOrderTransactionController::class, 'fetchMonthlyProductSalesComparison']);
Route::post('/shopOrderTransaction/fetchMonthlyProductCustomerImpact', [ShopOrderTransactionController::class, 'fetchMonthlyProductCustomerImpact']);
Route::post('/shopOrderTransaction/fetchMonthlySalesImpactAnalysis', [ShopOrderTransactionController::class, 'fetchMonthlySalesImpactAnalysis']);
Route::post('/shopOrderTransaction/fetchShopOrderTransactionListReportByDate', [ShopOrderTransactionController::class, 'fetchShopOrderTransactionListReportByDate']);
Route::post('/shopOrderTransaction/fetchShopOrderTransactionListReportByDateV2', [ShopOrderTransactionController::class, 'fetchShopOrderTransactionListReportByDateV2']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionAwaitingCompletionV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionAwaitingCompletionV2']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListReport/{id}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListReport']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionList', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionList']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionListV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListV2']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderRefundTransactionListV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderRefundTransactionListV2']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionPaidOutsideDateV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionPaidOutsideDateV2']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionPaidOutsidePeriodV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionPaidOutsidePeriodV2']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByIdV2/{id}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByIdV2'])->whereNumber('id');
Route::post('/shopOrderTransaction/fetctProductOrderTransaction/{id}', [ShopOrderTransactionController::class, 'fetctProductOrderTransaction']);
Route::post('/shopOrderTransaction/fetctProductOrderTransactionV2/{id}', [ShopOrderTransactionController::class, 'fetctProductOrderTransactionV2']);
Route::post('/shopOrderTransaction/fetchProductSoldHistory/{id}', [ShopOrderTransactionController::class, 'fetchProductSoldHistory']);
Route::post('/shopOrderTransaction/fetctPendingProductOrderTransaction/{id}', [ShopOrderTransactionController::class, 'fetctPendingProductOrderTransaction']);
Route::post('/shopOrderTransaction/fetctPendingProductOrderTransactionV2/{id}', [ShopOrderTransactionController::class, 'fetctPendingProductOrderTransactionV2']);
Route::post('/shopOrderTransaction/fetctPendingPickupProductOrderTransactionV2/{id}', [ShopOrderTransactionController::class, 'fetctPendingPickupProductOrderTransactionV2']);
Route::post('/shopOrderTransaction/fetchCombinedPendingPickupProductOrderTransactionV2/{id}', [ShopOrderTransactionController::class, 'fetchCombinedPendingPickupProductOrderTransactionV2']);
Route::post('/shopOrderTransaction/fetchPendingTransactionList', [ShopOrderTransactionController::class, 'fetchPendingTransactionList']);
Route::post('/shopOrderTransaction/fetchPendingTransactionListV2', [ShopOrderTransactionController::class, 'fetchPendingTransactionListV2']);
Route::post('/shopOrderTransaction/fetchPendingPickUp', [ShopOrderTransactionController::class, 'fetchPendingPickUp']);
Route::post('/shopOrderTransaction/fetchPendingPickUpV2', [ShopOrderTransactionController::class, 'fetchPendingPickUpV2']);
Route::post('/shopOrderTransaction/fetchDeliveryTransaction', [ShopOrderTransactionController::class, 'fetchDeliveryTransaction']);
Route::post('/shopOrderTransaction/fetchDeliveryTransactionV2', [ShopOrderTransactionController::class, 'fetchDeliveryTransactionV2']);
Route::post('/shopOrderTransaction/fetchPendingDeliveryTransaction', [ShopOrderTransactionController::class, 'fetchPendingDeliveryTransaction']);
Route::post('/shopOrderTransaction/fetchPendingDeliveryTransactionV2', [ShopOrderTransactionController::class, 'fetchPendingDeliveryTransactionV2']);

Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByIdDate/{id}/{date}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByIdDate']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByIdDateV2/{id}/{date}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByIdDateV2']);
Route::post('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByDateRangeV2', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByDateRangeV2']);
Route::post('/shopOrderTransaction/fetchUnconfirmedCustomerPaymentsV2', [ShopOrderTransactionController::class, 'fetchUnconfirmedCustomerPaymentsV2']);
Route::get('/shopOrderTransaction/fetchPrev/{id}/{today}/{type}', [ShopOrderTransactionController::class, 'fetchPrev']);
Route::get('/shopOrderTransaction/fetchPrevV2/{id}/{today}/{type}', [ShopOrderTransactionController::class, 'fetchPrevV2']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByDate/{date}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByDate']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByDateV2/{date}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByDateV2']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByStatus/{status}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByStatus']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransactionListByStatusV2/{status}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransactionListByStatusV2']);
Route::get('/shopOrderTransaction/fetchSortedProduct/{id}', [ShopOrderTransactionController::class, 'fetchSortedProduct']);
Route::post('/shopOrderTransaction/fetchProductSoldToday', [ShopOrderTransactionController::class, 'fetchProductSoldToday']);

Route::get('/shopOrderTransaction/fetchSortedCustomer/{id}', [ShopOrderTransactionController::class, 'fetchSortedCustomer']);
Route::get('/shopOrderTransaction/fetchShopOrderTransactionListByDate/{date}', [ShopOrderTransactionController::class, 'fetchShopOrderTransactionListByDate']);

// branch

Route::get('/shopOrderTransaction/fetchBranchOrder/{id}', [ShopOrderTransactionController::class, 'fetchBranchOrder']);
Route::get('/shopOrderTransaction/fetchShopOrderTransaction/{id}', [ShopOrderTransactionController::class, 'fetchShopOrderTransaction']);
Route::get('/shopOrderTransaction/fetchOnlineShopOrderTransaction/{id}', [ShopOrderTransactionController::class, 'fetchOnlineShopOrderTransaction']);
Route::put('/shopOrderTransaction/updateShopOrderTransactionStatus/{id}', [ShopOrderTransactionController::class, 'updateShopOrderTransactionStatus']);
Route::put('/shopOrderTransaction/updateShopOrderTransactionStatusV2/{id}', [ShopOrderTransactionController::class, 'updateShopOrderTransactionStatusV2']);
Route::put('/shopOrderTransaction/updateCentralAccountingStatus/{id}', [ShopOrderTransactionController::class, 'updateCentralAccountingStatus'])->whereNumber('id');
Route::put('/shopOrderTransaction/updateDate/{id}', [ShopOrderTransactionController::class, 'updateDate'])->whereNumber('id');
Route::post('/shopOrderTransaction/{id}/incrementPrintCount', [ShopOrderTransactionController::class, 'incrementPrintCount'])->whereNumber('id');
Route::put('/shopOrderTransaction/updateShopBranchStatus/{id}', [ShopOrderTransactionController::class, 'updateShopBranchStatus']);
Route::get('/shopOrderTransaction/reports/cancelledOrders', [ShopOrderTransactionController::class, 'cancelledOrders']);
Route::get('/shopOrderTransaction/reports/cancelledOrders/{id}', [ShopOrderTransactionController::class, 'cancelledOrderDetails'])->whereNumber('id');
Route::put('/shopOrderTransaction/{shopOrderTransaction}/cancel', [ShopOrderTransactionController::class, 'cancel'])->whereNumber('shopOrderTransaction');
Route::delete('/shopOrderTransaction/cancel/{shopOrderTransaction}', [ShopOrderTransactionController::class, 'cancel']);
Route::delete('/shopOrderTransaction/deleteShopOrderTransaction/{shopOrderTransaction}', [ShopOrderTransactionController::class, 'deleteShopOrderTransaction']);


Route::resource('/deliveryCustomer', 'App\Http\Controllers\DeliveryCustomerController');
Route::get('/deliveryCustomer/fetchDeliveryById/{id}', [DeliveryCustomerController::class, 'fetchDeliveryById']);
Route::delete('/deliveryCustomer/deleteTransaction/{id}', [DeliveryCustomerController::class, 'deleteTransaction']);

Route::get('/shopOrder/fetchDiscountSummary', [ShopOrderController::class, 'fetchDiscountSummary']);
Route::put('/shopOrder/{shopOrder}/cancel', [ShopOrderController::class, 'cancel'])->whereNumber('shopOrder');
Route::resource('/shopOrder', 'App\Http\Controllers\ShopOrderController');
Route::get('/shopOrder/fetchShopOrderDTO/{id}', [ShopOrderController::class, 'fetchShopOrderDTO']);
Route::get('/shopOrder/fetchShopOrder/{id}', [ShopOrderController::class, 'fetchShopOrder']);
Route::delete('/shopOrder/delete/{user}', [ShopOrderController::class, 'delete']);

Route::resource('/branchStockTransaction', 'App\Http\Controllers\BranchStockTransactionController');
Route::get('/branchStockTransaction/fetchBranchStockWarehouseList/{id}', [BranchStockTransactionController::class, 'fetchBranchStockWarehouseList']);


Route::resource('/shopType', 'App\Http\Controllers\ShopTypeController');

Route::resource('/expensesTypeV2', 'App\Http\Controllers\ExpenseTypeV2Controller');
Route::get('/expensesTypeV2/fetchExpenseTypeById/{id}', [ExpenseTypeV2Controller::class, 'fetchExpenseTypeById']);
Route::get('/expensesTypeV2/fetchExpenseTypeCategoryById/{id}/{id2}', [ExpenseTypeV2Controller::class, 'fetchExpenseTypeCategoryById']);
Route::get('/expensesTypeV2/fetchTypeByChart/{id}', [ExpenseTypeV2Controller::class, 'fetchTypeByChart']);


Route::resource('/expensesCategoryV2', 'App\Http\Controllers\ExpenseCategoryV2Controller');
Route::get('/expensesCategoryV2/fetchExpenseCategoryById/{id}', [ExpenseCategoryV2Controller::class, 'fetchExpenseCategoryById']);

Route::resource('/expensesV2', 'App\Http\Controllers\ExpenseV2Controller');
Route::get('/expensesV2/fetchExpenseV2ById/{id}', [ExpenseV2Controller::class, 'fetchExpenseV2ById']);
Route::post('/expensesV2/fetchExpenseByTypeaAndCategory', [ExpenseV2Controller::class, 'fetchExpenseByTypeaAndCategory']);


Route::resource('/chartOfAccounts', 'App\Http\Controllers\ChartOfAccountsController');



Route::resource('/expenseTransaction', 'App\Http\Controllers\ExpenseTransactionController');
Route::get('/expenseTransaction/fetchExpenseTransactionList/{id}', [ExpenseTransactionController::class, 'fetchExpenseTransactionList']);
Route::get('/expenseTransaction/fetchExpenseTransactionListV2/{date}', [ExpenseTransactionController::class, 'fetchExpenseTransactionListV2']);
Route::get('/expenseTransaction/fetchExpenseTransactionById/{id}', [ExpenseTransactionController::class, 'fetchExpenseTransactionById']);
Route::post('/expenseTransaction/searchExpenseTransactionList', [ExpenseTransactionController::class, 'searchExpenseTransactionList']);
Route::post('/expenseTransaction/searchExpenseTransactionListV2', [ExpenseTransactionController::class, 'searchExpenseTransactionListV2']);
Route::post('/expenseTransaction/getMonthlyExpenseComparisonV2', [ExpenseTransactionController::class, 'getMonthlyExpenseComparisonV2']);
Route::post('/expenseTransaction/searchAllExpenseTransactionList', [ExpenseTransactionController::class, 'searchAllExpenseTransactionList']);
Route::post('/expenseTransaction/getTotalExpense', [ExpenseTransactionController::class, 'getTotalExpense']);
Route::post('/expenseTransaction/getTotalExpenseWithFilters', [ExpenseTransactionController::class, 'getTotalExpenseWithFilters']);



Route::resource('/balanceTransaction', 'App\Http\Controllers\BalanceTransactionController');
// Route::get('/balanceTransaction/fetchBalanceTransactionById/{id}', [BalanceTransactionController::class, 'fetchBalanceTransactionById']);
Route::post('/balanceTransaction/fetchBalanceTransactionById', [BalanceTransactionController::class, 'fetchBalanceTransactionById']);

Route::resource('/balanceType', 'App\Http\Controllers\BalanceTypeController');


Route::resource('/expenses', 'App\Http\Controllers\ExpensesController');
Route::resource('/expensesType', 'App\Http\Controllers\ExpensesTypeController');
Route::get('/expensesType/fetchExpenseTypeTransaction/{id}', [ExpensesTypeController::class, 'fetchExpenseTypeTransaction']);


Route::resource('/expensesCategory', 'App\Http\Controllers\ExpensesCategoryController');
Route::post('/expenses/fetchExpensesTransactionByDate', [ExpensesController::class, 'fetchExpensesTransactionByDate']);
Route::get('/expenses/fetchExpensesTransaction/{id}', [ExpensesController::class, 'fetchExpensesTransaction']);
Route::get('/expenses/fetchExpensesMandatoryToday/{id}', [ExpensesController::class, 'fetchExpensesMandatoryToday']);
Route::get('/expenses/fetchExpensesNonMandatoryToday/{id}', [ExpensesController::class, 'fetchExpensesNonMandatoryToday']);

Route::get('/expenses/fetchExpensesTransactionToday/{id}', [ExpensesController::class, 'fetchExpensesTransactionToday']);
Route::get('/expenses/fetchExpensesByDate/{id}', [ExpensesController::class, 'fetchExpensesByDate']);

Route::get('/expenses/fetchExpensesTransactionById/{id}', [ExpensesController::class, 'fetchExpensesTransactionById']);
Route::get('/expenses/fetchExpenseById/{id}', [ExpensesController::class, 'fetchExpenseById']);

Route::resource('/modeOfPayment', 'App\Http\Controllers\ModeOfPaymentController');
Route::get('/modeOfPayment/fetchPaymentTypeByShopTransactionId/{id}', [ModeOfPaymentController::class, 'fetchPaymentTypeByShopTransactionId']);
Route::get('/modeOfPayment/fetchPaymentTypeByShopTransactionIdV2/{id}', [ModeOfPaymentController::class, 'fetchPaymentTypeByShopTransactionIdV2']);
Route::put('/modeOfPayment/updatePaidStatus/{id}', [ModeOfPaymentController::class, 'updatePaidStatus']);


Route::resource('/paymentType', 'App\Http\Controllers\PaymentTypeController');
Route::get('/paymentType/fetchEnablePaymentType/{id}', [PaymentTypeController::class, 'fetchEnablePaymentType']);


Route::resource('/stockOrder', 'App\Http\Controllers\StockOrderController');
Route::get('/shopOrderTransaction/fetchShopOrderTransactionList/{id}', [ShopOrderTransactionController::class, 'fetchShopOrderTransactionList']);



Route::resource('/productSupplier', 'App\Http\Controllers\ProductSupplierController');
Route::get('/productSupplier/fetchProductSupplierById/{id}', [ProductSupplierController::class, 'fetchProductSupplierById']);
Route::get('/productSupplier/fetchSupplierByProductId/{id}', [ProductSupplierController::class, 'fetchSupplierByProductId']);


Route::resource('/modeOfPaymentPo', 'App\Http\Controllers\ModeOfPaymentPoController');
Route::get('/modeOfPaymentPo/fetchPaymentTypePoByShopTransactionId/{id}', [ModeOfPaymentPoController::class, 'fetchPaymentTypePoByShopTransactionId']);
Route::post('/modeOfPaymentPo/fetchSupplierPaymentTransactionListByDateRange', [ModeOfPaymentPoController::class, 'fetchSupplierPaymentTransactionListByDateRange']);
Route::get('/modeOfPaymentPo/fetchCreditCardPaymentDTO/{id}', [ModeOfPaymentPoController::class, 'fetchCreditCardPaymentDTO']);
Route::put('/modeOfPaymentPo/setToCompleteCreditCard/{id}', [ModeOfPaymentPoController::class, 'setToCompleteCreditCard']);
Route::post('/modeOfPaymentPo/updateOnlinePaymentPO', [ModeOfPaymentPoController::class, 'updateOnlinePaymentPO']);



Route::resource('/paymentTerm', 'App\Http\Controllers\PaymentTermController');

Route::resource('/paymentTypePo', 'App\Http\Controllers\PaymentTypePoController');
Route::get('/paymentTypePo/findByCategory/{id}', [PaymentTypePoController::class, 'findByCategory']);
Route::post('/paymentTypePo/findByCategoryV2/{id}', [PaymentTypePoController::class, 'findByCategoryV2']);
Route::get('/paymentTerm/fetchNotCashList/{id}', [PaymentTermController::class, 'fetchNotCashList']);
Route::get('/paymentTerm/fetchCashAndOnline/{id}', [PaymentTermController::class, 'fetchCashAndOnline']);

Route::get('/paymentTerm/fetchPaymentTermCreditCard/{id}', [PaymentTermController::class, 'fetchPaymentTermCreditCard']);

Route::get('/paymentTerm/fetchByPaymentTerm/{id}', [PaymentTermController::class, 'fetchByPaymentTerm']);
Route::get('/paymentTerm/fetchByPaymentTypePo/{id}', [PaymentTermController::class, 'fetchByPaymentTypePo']);
Route::get('/paymentTerm/fetchOrderSupplierByPaymentType/{id}', [PaymentTermController::class, 'fetchOrderSupplierByPaymentType']);
Route::get('/paymentTerm/fetchCreditCardPaymentList/{id}', [PaymentTermController::class, 'fetchCreditCardPaymentList']);
Route::get('/paymentTerm/fetchCreditCardPaymentListV2/{id}', [PaymentTermController::class, 'fetchCreditCardPaymentListV2']);
Route::get('/paymentTerm/fetchCreditCardPaymentListV3/{id}', [PaymentTermController::class, 'fetchCreditCardPaymentListV3']);
Route::get('/paymentTerm/fetchInstallmenttList/{id}', [PaymentTermController::class, 'fetchInstallmenttList']);


Route::resource('/creditCardPayment', 'App\Http\Controllers\CreditCardPaymentController');
Route::get('/creditCardPayment/fetchCreditCardByMOP/{id}', [CreditCardPaymentController::class, 'fetchCreditCardByMOP']);

Route::resource('/installmentPayment', 'App\Http\Controllers\InstallmentPaymentController');
Route::get('/installmentPayment/fetchInstallmentPayment/{id}', [InstallmentPaymentController::class, 'fetchInstallmentPayment']);

Route::resource('/installmentPaymentTransaction', 'App\Http\Controllers\InstallmentPaymentTransactionController');
Route::get('/installmentPaymentTransaction/fetchInstallmentTransactionByMOP/{id}', [InstallmentPaymentTransactionController::class, 'fetchInstallmentTransactionByMOP']);
Route::get('/installmentPaymentTransaction/fetchPromoInstallmentList/{id}', [InstallmentPaymentTransactionController::class, 'fetchPromoInstallmentList']);

Route::resource('/loan', 'App\Http\Controllers\LoanController');
Route::get('/loan/fetchInstallmentList/{id}', [LoanController::class, 'fetchInstallmentList']);

Route::resource('/loanTransaction', 'App\Http\Controllers\LoanTransactionController');
Route::get('/loanTransaction/fetchloanTransactionV2/{id}', [LoanTransactionController::class, 'fetchloanTransactionV2']);

Route::resource('/creditCardDue', 'App\Http\Controllers\CreditCardDueController');
Route::get('/creditCardDue/fetallCreditDueById/{id}', [CreditCardDueController::class, 'fetallCreditDueById']);
Route::get('/creditCardDue/fetchCreditCardDueList/{id}', [CreditCardDueController::class, 'fetchCreditCardDueList']);
Route::get('/creditCardDue/fetchCreditCardPaidList/{id}', [CreditCardDueController::class, 'fetchCreditCardPaidList']);
Route::get('/creditCardDue/fetchChequeDueList/{id}', [CreditCardDueController::class, 'fetchChequeDueList']);
Route::get('/creditCardDue/fetchChequePaidList/{id}', [CreditCardDueController::class, 'fetchChequePaidList']);
Route::post('/creditCardDue/createCreditDueYearly', [CreditCardDueController::class, 'createCreditDueYearly']);

Route::get('/creditCardDue/fetchCreditCardDetail/{id}', [CreditCardDueController::class, 'fetchCreditCardDetail']);
Route::get('/creditCardDue/fetchPaymentTypeDetail/{id}', [CreditCardDueController::class, 'fetchPaymentTypeDetail']);
Route::post('/creditCardDue/saveCreditCardPay', [CreditCardDueController::class, 'saveCreditCardPay']);


Route::resource('/creditCardInstallmentDtails', 'App\Http\Controllers\CreditCardInstallmentDtailsController');
Route::get('/creditCardInstallmentDtails/fetchCreditCardInstallmentDetail/{id}', [CreditCardInstallmentDtailsController::class, 'fetchCreditCardInstallmentDetail']);




Route::resource('/creditCardPay', 'App\Http\Controllers\CreditCardPayController');
Route::get('/creditCardPay/fetchCreditCardPayById/{id}', [CreditCardPayController::class, 'fetchCreditCardPayById']);
Route::get('/creditCardPay/fetchCreditCardPayByPaymentType/{id}', [CreditCardPayController::class, 'fetchCreditCardPayByPaymentType']);
Route::get('/creditCardPay/fetchCreditCardDueByInstallment/{id}', [CreditCardPayController::class, 'fetchCreditCardDueByInstallment']);







Route::resource('/banks', 'App\Http\Controllers\BankController');



// Route::group(['middleware' => 'auth:sanctum'], function(){
    
//     Route::get('/register', [AuthController::class, 'fetchUserList']);
//     Route::post('register', [AuthController::class, 'register']);
// Route::resource('/userProfiles', 'App\Http\Controllers\UserProfileController');
// Route::resource('/categories', 'App\Http\Controllers\CategoryController');

// Route::resource('/products', 'App\Http\Controllers\ProductController');
// Route::resource('/brands', 'App\Http\Controllers\BrandController');
// });

// Route::get('/register', [AuthController::class, 'fetchUserList']);

// Route::resource('/userProfiles', 'App\Http\Controllers\UserProfileController');
// Route::resource('/categories', 'App\Http\Controllers\CategoryController');

// Route::resource('/products', 'App\Http\Controllers\ProductController');
// Route::resource('/brands', 'App\Http\Controllers\BrandController');


// Route::get('/categories', 'App\Http\Controllers\CategoryController@index');
// Route::get('/categories/{id}', 'App\Http\Controllers\CategoryController@show');
// Route::post('/categories', 'App\Http\Controllers\CategoryController@store');
// Route::put('/categories/{category}', 'App\Http\Controllers\CategoryController@update');
// Route::delete('/categories/{category}', 'App\Http\Controllers\CategoryController@destroy');
// Route::get('/categories/getId/{category_name}', 'App\Http\Controllers\CategoryController@getId');5
