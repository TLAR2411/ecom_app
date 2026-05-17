<?php

use App\Http\Controllers\Api\Accounting\AccountantController;
use App\Http\Controllers\Api\Accounting\AccountingDashboardController;
use App\Http\Controllers\Api\Accounting\AccountTypeController;
use App\Http\Controllers\Api\Accounting\BankController;
use App\Http\Controllers\Api\Accounting\ChartAccountController;
use App\Http\Controllers\Api\Accounting\JournalClassController;
use App\Http\Controllers\Api\Accounting\JournalController;
use App\Http\Controllers\Api\Accounting\JournalReportController;
use App\Http\Controllers\Api\Accounting\JournalSettingController;
use App\Http\Controllers\Api\Accounting\PersonController;
use Illuminate\Support\Facades\Route;

Route::post("accounting-dashboard-summary", [AccountingDashboardController::class, 'summary']);
Route::post("accounting-dashboard-income-expense-profit", [AccountingDashboardController::class, 'incomeExpenseProfit']);

Route::post("bank-all", [BankController::class, "all"]);

Route::post("account-types-all", [AccountTypeController::class, "all"]);
Route::post("account-types-show", [AccountTypeController::class, "show"]);
Route::post("account-types-list", [AccountTypeController::class, "list"])->middleware(['auth:api', 'permission:view-account-types']);
Route::post("account-types-store", [AccountTypeController::class, "store"])->middleware(['auth:api', 'permission:add-account-types']);
Route::post("account-types-update", [AccountTypeController::class, "update"])->middleware(['auth:api', 'permission:edit-account-types']);
Route::post("account-types-delete", [AccountTypeController::class, "delete"])->middleware(['auth:api', 'permission:delete-account-types']);
// Route::post("account-types-disable", [AccountTypeController::class, "disable"]);

Route::post("chart-accounts-all", [ChartAccountController::class, "all"]);
Route::post("chart-accounts-show", [ChartAccountController::class, "show"]);
Route::post("chart-accounts-list", [ChartAccountController::class, "list"])->middleware(['auth:api', 'permission:view-chart-accounts']);
Route::post("chart-accounts-store", [ChartAccountController::class, "store"])->middleware(['auth:api', 'permission:add-chart-accounts']);
Route::post("chart-accounts-update", [ChartAccountController::class, "update"])->middleware(['auth:api', 'permission:edit-chart-accounts']);
Route::post("chart-accounts-delete", [ChartAccountController::class, "delete"])->middleware(['auth:api', 'permission:delete-chart-accounts']);
Route::post("chart-accounts-disable", [ChartAccountController::class, "disable"]);

Route::post("journals-all", [JournalController::class, "all"]);
Route::post("journals-show", [JournalController::class, "show"]);
Route::post("journals-show-detail", [JournalController::class, "showDetail"]);
Route::post("journals-list", [JournalController::class, "list"])->middleware(['auth:api', 'permission:view-journals']);
Route::post("journals-list-income", [JournalController::class, "listIncome"])->middleware(['auth:api', 'permission:view-journals']);
Route::post("journals-list-expense", [JournalController::class, "listExpense"])->middleware(['auth:api', 'permission:view-journals']);
Route::post("journals-store", [JournalController::class, "store"])->middleware(['auth:api', 'permission:add-journals']);
Route::post("journals-update", [JournalController::class, "update"])->middleware(['auth:api', 'permission:edit-journals']);
Route::post("journals-delete", [JournalController::class, "delete"])->middleware(['auth:api', 'permission:delete-journals']);

Route::post("accountants-all", [AccountantController::class, "all"]);
Route::post("accountants-show", [AccountantController::class, "show"]);
Route::post("accountants-list", [AccountantController::class, "list"])->middleware(['auth:api', 'permission:view-accountants']);
Route::post("accountants-store", [AccountantController::class, "store"])->middleware(['auth:api', 'permission:add-accountants']);
Route::post("accountants-update", [AccountantController::class, "update"])->middleware(['auth:api', 'permission:edit-accountants']);
Route::post("accountants-delete", [AccountantController::class, "delete"])->middleware(['auth:api', 'permission:delete-accountants']);

Route::post("people-all", [PersonController::class, "all"]);
Route::post("people-show", [PersonController::class, "show"]);
Route::post("people-list", [PersonController::class, "list"])->middleware(['auth:api', 'permission:view-people']);
Route::post("people-store", [PersonController::class, "store"])->middleware(['auth:api', 'permission:add-people']);
Route::post("people-update", [PersonController::class, "update"])->middleware(['auth:api', 'permission:edit-people']);
Route::post("people-delete", [PersonController::class, "delete"])->middleware(['auth:api', 'permission:delete-people']);
Route::post("people-disable", [PersonController::class, "disable"]);

Route::post("journal-classes-all", [JournalClassController::class, "all"]);
Route::post("journal-classes-show", [JournalClassController::class, "show"]);
Route::post("journal-classes-list", [JournalClassController::class, "list"])->middleware(['auth:api', 'permission:view-journal-classes']);
Route::post("journal-classes-store", [JournalClassController::class, "store"])->middleware(['auth:api', 'permission:add-journal-classes']);
Route::post("journal-classes-update", [JournalClassController::class, "update"])->middleware(['auth:api', 'permission:edit-journal-classes']);
Route::post("journal-classes-delete", [JournalClassController::class, "delete"])->middleware(['auth:api', 'permission:delete-journal-classes']);

Route::post("journal-settings-all", [JournalSettingController::class, "all"]);
Route::post("journal-settings-show", [JournalSettingController::class, "show"]);
Route::post("journal-settings-update", [JournalSettingController::class, "update"]);

Route::post("balance-sheet-summary-reports", [JournalReportController::class, "balanceSheetSummary"]);
Route::post("balance-sheet-monthly-reports", [JournalReportController::class, "balanceSheetMonthly"]);
Route::post("balance-sheet-yearly-reports", [JournalReportController::class, "balanceSheetYearly"]);

Route::post("profit-and-loss-summary-reports", [JournalReportController::class, "profitAndLossSummary"]);
Route::post("profit-and-loss-by-branch-reports", [JournalReportController::class, "profitAndLossByBranch"]);
Route::post("profit-and-loss-monthly-reports", [JournalReportController::class, "profitAndLossMonthly"]);
Route::post("profit-and-loss-yearly-reports", [JournalReportController::class, "profitAndLossYearly"]);
Route::post("the-executive-summary-reports", [JournalReportController::class, "theExecutiveSummary"]);
Route::post("expense-summary-reports", [JournalReportController::class, "expenseSummary"]);
Route::post("cash-flow-summary-reports", [JournalReportController::class, "cashFlowSummary"]);