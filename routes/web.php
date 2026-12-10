<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\Backend\CustomerGroupController;
use App\Http\Controllers\CronJobController;
use App\Http\Controllers\Frontend\DashboardController;
use App\Http\Controllers\Frontend\DepositController;
use App\Http\Controllers\Frontend\MpesaDepositController;
use App\Http\Controllers\Frontend\ForexAccountController;
use App\Http\Controllers\Frontend\TradingAccountsController;
use App\Http\Controllers\Frontend\GatewayController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\InvestController;
use App\Http\Controllers\Frontend\IpnController;
use App\Http\Controllers\Frontend\KycController;
use App\Http\Controllers\Frontend\MultiLevelIBController;
use App\Http\Controllers\Frontend\MarketsController;
use App\Http\Controllers\Frontend\MoreController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\ReferralController;
use App\Http\Controllers\Frontend\ForexSchemaController;
use App\Http\Controllers\Frontend\SendMoneyController;
use App\Http\Controllers\Frontend\SettingController;
use App\Http\Controllers\Frontend\StatusController;
use App\Http\Controllers\Frontend\TicketController;
use App\Http\Controllers\Frontend\TransactionController;
use App\Http\Controllers\Frontend\UserController;
use App\Http\Controllers\Frontend\WalletController;
use App\Http\Controllers\Frontend\WithdrawController;
use App\Http\Controllers\Frontend\IBController;
use App\Http\Controllers\Frontend\TransferController;
use App\Http\Controllers\Frontend\OffersController;
use App\Http\Controllers\SumsubController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\UserIbRuleController;
use App\Http\Controllers\Frontend\PositionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\UserBranchFormController;
use App\Traits\ForexApiTrait;
use App\Http\Controllers\WebhookController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::post('subscriber', [HomeController::class, 'subscribeNow'])->name('subscriber');

//Static Page
Route::get('/{page}', PageController::class)->name('page')->where('page', 'schema|how-it-works|about-us|faq|rankings|blog|contact|privacy-policy|terms-and-conditions');

//Dynamic Page
Route::get('page/{section}', [PageController::class, 'getPage'])->name('dynamic.page');

Route::get('blog/{id}', [PageController::class, 'blogDetails'])->name('blog-details');
Route::post('mail-send', [PageController::class, 'mailSend'])->name('mail-send');

//User Part
// Admin impersonation - return to admin panel (must be before other user routes)
Route::get('user/return-to-admin', [\App\Http\Controllers\Backend\UserController::class, 'stopUserImpersonation'])
    ->middleware(['auth'])
    ->name('user.return-to-admin');

Route::group(['middleware' => ['auth', '2fa','isActive', 'payment_access', 'set.session.lifetime:web', 'check.email.verified', 'KYC'], 'prefix' => 'user', 'as' => 'user.'], function () {
    //dashboard
    Route::get('dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('markets', [MarketsController::class, 'index'])->name('markets.index');
    Route::get('more', [MoreController::class, 'index'])->name('more.index');
    Route::get('more/features/{feature}', [MoreController::class, 'feature'])->name('more.feature');

    //user notify
    Route::get('notify', [UserController::class, 'notifyUser'])->name('notify');
    Route::get('notification/all', [UserController::class, 'allNotification'])->name('notification.all');
    Route::get('latest-notification', [UserController::class, 'latestNotification'])->name('latest-notification');
    Route::get('notification-read/{id}', [UserController::class, 'readNotification'])->name('read-notification');

    //change Password
    Route::get('/change-password', [UserController::class, 'changePassword'])->name('change.password');
    Route::post('/password-store', [UserController::class, 'newPassword'])->name('new.password');

    Route::get('kyc', [KycController::class, 'kyc'])->name('kyc');
    Route::post('kyc/local-simulate', [KycController::class, 'simulateLocalKyc'])
        ->name('kyc.local-simulate');

    //kyc apply
    Route::group(['prefix' => 'kyc', 'as' => 'kyc.', 'controller' => KycController::class], function () {
        //        Route::get('kyc', [KycController::class, 'kyc'])->name('kyc');
        Route::get('/basic', [KycController::class, 'basicKyc'])->name('basic');
        Route::get('/level3', [KycController::class, 'kycLevel3'])->name('level3');
        Route::get('/{id}', [KycController::class, 'kycData'])->name('data');
        Route::post('submit', [KycController::class, 'submit'])->name('submit');
        Route::post('level3-submit', [KycController::class, 'submitLevel3'])->name('level3.submit');
    });
    Route::get('automatic/kyc', [SumsubController::class, 'advanceKyc'])->name('kyc.automatic');
    Route::get('kyc/advance', [SumsubController::class, 'advanceKyc'])->name('kyc.advance');
    Route::get('accountTypes', [ForexSchemaController::class, 'index'])->name('schema');
    Route::get('accountType-preview/{id}', [ForexSchemaController::class, 'schemaPreview'])->name('schema.preview');

    //Forex accounts
    Route::post('forex-account-create-now', [ForexAccountController::class, 'forexAccountCreateNow'])->name('forex-account-create-now');
    Route::post('accounts/{account}/demo-balance', [\App\Http\Controllers\Frontend\DashboardController::class, 'setDemoBalance'])->name('accounts.demo-balance')->middleware('throttle:10,1')->withoutMiddleware('KYC');
    Route::get('trades', [\App\Http\Controllers\Frontend\PortfolioController::class, 'index'])->name('trades.index')->withoutMiddleware('KYC');
    Route::get('trading-accounts', [TradingAccountsController::class, 'index'])->name('trading-accounts.index')->withoutMiddleware('KYC');
    Route::post('trading-accounts', [TradingAccountsController::class, 'store'])->name('trading-accounts.store')->withoutMiddleware('KYC');
    Route::post('trading-accounts/{account}/reset-password', [TradingAccountsController::class, 'resetPassword'])->name('trading-accounts.reset-password')->middleware('throttle:5,1')->withoutMiddleware('KYC');
    Route::get('accounts/{account}/manage', [TradingAccountsController::class, 'manage'])->name('account-management.show')->withoutMiddleware('KYC');
    Route::post('accounts/{account}/manage/rename', [TradingAccountsController::class, 'rename'])->name('account-management.rename')->middleware('throttle:10,1')->withoutMiddleware('KYC');
    Route::post('accounts/{account}/manage/leverage', [TradingAccountsController::class, 'updateLeverage'])->name('account-management.leverage')->middleware('throttle:5,1')->withoutMiddleware('KYC');
    Route::post('accounts/{account}/manage/close-request', [TradingAccountsController::class, 'requestClosure'])->name('account-management.close-request')->middleware('throttle:5,1')->withoutMiddleware('KYC');
    Route::post('accounts/{account}/manage/investor-password-reset', [TradingAccountsController::class, 'resetInvestorPassword'])->name('account-management.investor-password-reset')->middleware('throttle:5,1')->withoutMiddleware('KYC');
    Route::post('accounts/{account}/manage/legacy-password-reset', [TradingAccountsController::class, 'resetLegacyTradingPassword'])->name('account-management.legacy-password-reset')->middleware('throttle:5,1')->withoutMiddleware('KYC');
    Route::post('accounts/{account}/manage/legacy-investor-password-reset', [TradingAccountsController::class, 'resetLegacyInvestorPassword'])->name('account-management.legacy-investor-password-reset')->middleware('throttle:5,1')->withoutMiddleware('KYC');
    Route::get('accounts/{account}/transfer', [TradingAccountsController::class, 'transfer'])->name('account-management.transfer');
    Route::post('accounts/{account}/transfer', [TradingAccountsController::class, 'submitTransfer'])->name('account-management.transfer.submit')->middleware('throttle:5,1');
    Route::get('forex-account-logs', [ForexAccountController::class, 'forexAccountLogs'])->name('forex-account-logs');
    Route::get('test/{account?}', [ForexAccountController::class, 'testForexAccount'])->name('forex-account-test');
    Route::get('invest-cancel/{id}', [ForexAccountController::class, 'investCancel'])->name('invest-cancel');
    Route::get('get/api/{id?}', [ForexAccountController::class, 'getAccount'])->name('get-account');
    Route::group(['prefix' => 'forex', 'as' => 'forex.'], function () {
        Route::post('get/leverage', [ForexAccountController::class, 'getLeverage'])->name('get.leverage');
        Route::post('update/account', [ForexAccountController::class, 'updateAccountInfo'])->name('update.account');

        Route::get('log', [ForexAccountController::class, 'depositLog'])->name('log');
        Route::get('stats', [ForexAccountController::class, 'accountStats'])->name('stats');

        Route::get('ordersHistory', [PositionController::class, 'index'])->name('ordersHistory');
        Route::get('orders', [PositionController::class, 'getOrders'])->name('getOrders');
    });

    //invest accounts
    Route::post('invest-now', [InvestController::class, 'investNow'])->name('invest-now');
    Route::get('invest-logs', [InvestController::class, 'investLogs'])->name('invest-logs');
    Route::get('invest-cancel/{id}', [InvestController::class, 'investCancel'])->name('invest-cancel');

    //History
    Route::group(['prefix' => 'history', 'as' => 'history.'], function () {
        Route::get('transactions', [TransactionController::class, 'transactions'])->name('transactions');
        Route::get('trading-accounts', [TransactionController::class, 'forexTransactions'])->name('tradingAccounts');
        Route::post('transactions/export', [TransactionController::class, 'export'])->name('transactions.export');

    });

    // Deposit
    Route::group(['prefix' => 'deposit', 'as' => 'deposit.'], function () {
        Route::get('', [DepositController::class, 'deposit'])->name('amount');
        Route::get('methods', [DepositController::class, 'depositMethods'])->name('methods');
        Route::get('mpesa', [MpesaDepositController::class, 'create'])->name('mpesa.create');
        Route::post('mpesa', [MpesaDepositController::class, 'initiate'])->middleware('throttle:6,1')->name('mpesa.initiate');
        Route::get('mpesa/{reference}/status', [MpesaDepositController::class, 'status'])->name('mpesa.status');
        Route::get('gateway/{code}', [GatewayController::class, 'gateway'])->name('gateway');
        Route::post('now', [DepositController::class, 'depositNow'])->name('now');
        Route::post('demo/now', [DepositController::class, 'depositDemoNow'])->name('demo.now');
        Route::get('log', [DepositController::class, 'depositLog'])->name('log');
        Route::post('log/export', [DepositController::class, 'export'])->name('log.export');

        Route::get('redeem-voucher', [DepositController::class, 'redeemVoucher'])->name('redeem.voucher');
        Route::post('get-voucher', [DepositController::class, 'getVoucher'])->name('get.voucher');
        Route::post('redeem-now', [DepositController::class, 'redeemNow'])->name('redeem.now');

    });

    // Multi Level
    Route::group(['middleware' => 'IB','prefix' => 'multi-level/ib', 'as' => 'multi-level.ib.'], function () {
        Route::get('dashboard', [MultiLevelIBController::class, 'index'])->name('dashboard');
        Route::get('rules', [MultiLevelIBController::class, 'rules'])->name('rules');
        Route::post('/get-schemes', [MultiLevelIBController::class, 'getSchemes'])->name('get.schemes');
        Route::post('/get-scheme-rules', [MultiLevelIBController::class, 'getSchemeRules'])->name('get.scheme.rules');
    });
    Route::group(['middleware' => 'IB','prefix' => 'ib/rule', 'as' => 'ib.rule.'], function () {
        Route::post('/store', [UserIbRuleController::class, 'store'])->name('store');
        Route::get('//{id}/levels', [UserIbRuleController::class, 'showLevels'])->name('levels');
        Route::post('/level/update', [UserIbRuleController::class, 'updateLevels'])->name('level.update');

    });

    //Send Money
    Route::group(['middleware' => 'KYC', 'prefix' => 'send-money', 'as' => 'send-money.', 'controller' => SendMoneyController::class], function () {
        Route::get('/', 'sendMoney')->name('view');
        Route::post('now', 'sendMoneyNow')->name('now');
        Route::get('/internal', 'sendMoneyInternal')->name('internal-view');
        Route::post('internal-now', 'sendMoneyInternalNow')->name('internal-now');
        Route::get('log', 'sendMoneyLog')->name('log');
        Route::post('log/export', 'export')->name('log.export');

    });

    //User Wallet Management
    Route::resource('wallet', WalletController::class);

    //wallet exchange
    Route::get('wallet-exchange', [UserController::class, 'walletExchange'])->name('wallet-exchange');
    Route::post('wallet-exchange-now', [UserController::class, 'walletExchangeNow'])->name('wallet-exchange-now');

    //withdraw
    Route::group(['middleware' => 'KYC', 'prefix' => 'withdraw', 'as' => 'withdraw.', 'controller' => WithdrawController::class], function () {
        //withdraw methods
        Route::resource('account', WithdrawController::class)->except('show');
        Route::get('account/{id}', 'show')->name('account.show');
        //user withdraw
        Route::get('/', 'withdraw')->name('view');
        Route::get('details/{accountId}/{amount?}', 'details')->name('details');
        Route::get('method/{id}', 'withdrawMethod')->name('method');
        Route::post('now', 'withdrawNow')->name('now');
        Route::get('log', 'withdrawLog')->name('log');
        Route::post('log/export', 'export')->name('log.export');
        Route::post('verify-otp', 'verifyOtp')->name('otp.verify');
        Route::post('resend-otp', 'resendOtp')->name('otp.resend');
        // Google Authenticator verification for withdraw and account creation
        Route::post('verify-ga', 'verifyGaForWithdraw')->name('ga.verify');
        
        // OTP verification for account creation
        Route::get('account/verify-otp', 'showOtpVerification')->name('account.verify-otp');
        Route::post('account/verify-otp', 'verifyAccountCreationOtp')->name('account.verify-otp.post');
        Route::post('account/resend-otp', 'resendAccountCreationOtp')->name('account.resend-otp');
        // Google Authenticator verification for account creation
        Route::post('account/verify-ga', 'verifyGaForAccountCreation')->name('account.verify-ga.post');
    });
    //email check
    Route::get('exist/{email}', [UserController::class, 'userExist'])->name('exist');
    Route::get('exist/account/{account}', [ForexAccountController::class, 'userAccountExist'])->name('account.exist');
    //support ticket
    Route::group(['prefix' => 'support-ticket', 'as' => 'ticket.', 'controller' => TicketController::class], function () {
        Route::get('index', 'index')->name('index');
        Route::get('new', 'newTicket')->name('new');
        Route::post('new-store', 'store')->name('new-store');
        Route::post('reply', 'reply')->name('reply');
        Route::get('show/{uuid}', 'show')->name('show');
        Route::get('close-now/{uuid}', 'closeNow')->name('close.now');
    });

    Route::group(['middleware' => 'KYC'], function () {
        Route::get('referral', [ReferralController::class, 'referral'])->name('referral');
        Route::get('ib-request', [ReferralController::class, 'ibRequest'])->name('ib.request');
        Route::get('referral/members', [ReferralController::class, 'referralMembers'])->name('referral.members');
        Route::get('referral/advertisement/material', [ReferralController::class, 'advertisementMaterial'])->name('referral.advertisement.material');
        Route::get('download/image/{filename}', [ReferralController::class, 'download'])->where('filename', '.*')->name('image.download');

        Route::get('referral/network', [ReferralController::class, 'network'])->name('referral.network');
        Route::get('referral/reports', [ReferralController::class, 'reports'])->name('referral.reports');
        Route::get('referral/history', [ReferralController::class, 'history'])->name('referral.history');
        Route::post('referral/history/export', [ReferralController::class, 'exportHistory'])->name('referral.history.export');
        Route::get('ranking-badge', [UserController::class, 'rankingBadge'])->name('ranking-badge');
    });
    //    Route::get('referral/advertisement-material', function () {
    //        return view('frontend::referral.index');
    //    })->name('referral.advertisement-material');

    //settings
    Route::group(['prefix' => 'settings', 'as' => 'setting.', 'controller' => SettingController::class], function () {
        Route::get('/profile', 'profile')->name('profile');
        Route::get('/profile/edit', 'editProfile')->name('profile.edit');
        Route::get('/security', 'security')->name('security');
        Route::get('/', 'settings')->name('show');
        Route::get('/personal-information', 'personalInformation')->name('personal-information');
        Route::get('/personal-details', 'personalDetails')->name('personal-details');
        Route::get('2fa', 'twoFa')->name('2fa');
        Route::post('action-2fa', 'actionTwoFa')->name('action-2fa');
        Route::post('profile-update', 'profileUpdate')->name('profile-update');
        Route::post('info-update', 'infoUpdate')->name('info-update');
        Route::post('update-avatar', 'updateAvatar')->name('updateAvatar');

        Route::post('/2fa/verify', function (\Illuminate\Support\Facades\Request $request) {
            //            dd($request->all());
            //            dd(Auth::guard('admin')->check(),Auth::guard('web')->check());
            return redirect(route('user.dashboard'));
        })->name('2fa.verify');

        Route::get('/preference', 'preference')->name('preference');
        Route::post('/preference-language', 'updateLanguage')->name('preference.language');
        Route::post('/preference-theme', 'updateUserTheme')->name('preference.theme');

        Route::get('/tools', 'tools')->name('tools');
    });
});

//translate
Route::get('language-update', [HomeController::class, 'languageUpdate'])->name('language-update');

//Gateway Manage
Route::get('gateway-list', [GatewayController::class, 'gatewayList'])->name('gateway.list')->middleware('XSS', 'translate', 'auth');

//Gateway status
Route::group(['controller' => StatusController::class, 'prefix' => 'status', 'as' => 'status.'], function () {
    Route::match(['get', 'post'], '/success', 'success')->name('success');
    Route::match(['get', 'post'], '/cancel', 'cancel')->name('cancel');
    Route::match(['get', 'post'], '/pending', 'pending')->name('pending');
    Route::match(['get', 'post'], '/pending', 'pending')->name('pending');
});

//Instant payment notification
Route::group(['prefix' => 'ipn', 'as' => 'ipn.', 'controller' => IpnController::class, 'middleware' => ['ipn']], function () {
    Route::post('mpesa', [MpesaDepositController::class, 'callback'])->name('mpesa.callback');
    Route::post('coinpayments', 'coinpaymentsIpn')->name('coinpayments');
    Route::post('nowpayments', 'nowpaymentsIpn')->name('nowpayments');
    Route::post('bridgerpay', 'bridgerpayIpn')->name('bridgerpay');
    Route::post('match2pay', 'match2payIpn')->name('match2pay');
    Route::post('uniwire', 'uniwireIpn')->name('uniwire');
    Route::post('cryptomus', 'cryptomusIpn')->name('cryptomus');
    Route::get('paypal', 'paypalIpn')->name('paypal');
    Route::post('mollie', 'mollieIpn')->name('mollie');
    Route::any('perfectmoney', 'perfectMoneyIpn')->name('perfectMoney');
    Route::get('paystack', 'paystackIpn')->name('paystack');
    Route::get('flutterwave', 'flutterwaveIpn')->name('flutterwave');
    Route::post('coingate', 'coingateIpn')->name('coingate');
    Route::get('monnify', 'monnifyIpn')->name('monnify');
    Route::get('non-hosted-securionpay', 'nonHostedSecurionpayIpn')->name('non-hosted.securionpay')->middleware(['auth', 'XSS']);
    Route::post('coinremitter', 'coinremitterIpn')->name('coinremitter');
    Route::post('btcpay', 'btcpayIpn')->name('btcpay');
    Route::post('binance', 'binanceIpn')->name('binance');
    Route::get('blockchain', 'blockchainIpn')->name('blockchain');
    Route::get('instamojo', 'instamojoIpn')->name('instamojo');
    Route::post('paytm', 'paytmIpn')->name('paytm');
    Route::post('razorpay', 'razorpayIpn')->name('razorpay');
    Route::post('twocheckout', 'twocheckoutIpn')->name('twocheckout');
    Route::post('jenapay', 'jenapayIpn')->name('jenapay');
});

//site others
Route::get('theme-mode', [HomeController::class, 'themeMode'])->name('mode-theme');

//without auth
Route::get('accountType-select/{id}', [ForexSchemaController::class, 'schemaSelect'])->name('user.schema.select');
Route::get('notification-tune', [AppController::class, 'notificationTune'])->name('notification-tune');

//site cron job
Route::get('cron-job/investment', [CronJobController::class, 'investmentCronJob'])->name('cron-job.investment');
Route::get('cron-job/profit/clear', [CronJobController::class, 'profitClearCronJob'])->name('cron-job.profit.clear');
Route::get('cron-job/referral', [CronJobController::class, 'referralCronJob'])->name('cron-job.referral');
Route::get('cron-job/user-ranking', [CronJobController::class, 'userRanking'])->name('cron-job.user-ranking');


Route::get('user/ib-program', [IBController::class, 'index'])->name('user.ib-program');
Route::post('/ib/transfer/balance', [IBController::class, 'ibTransferBalance'])->name('ib.transfer.balance');
Route::post('ib-program/store', [IBController::class, 'store'])->name('user.ib-program.store');

// Payment Deposit Request Routes
Route::get('user/payment-deposit', [\App\Http\Controllers\Frontend\PaymentDepositController::class, 'index'])->name('user.payment-deposit');
Route::post('user/payment-deposit/store', [\App\Http\Controllers\Frontend\PaymentDepositController::class, 'store'])->name('user.payment-deposit.store');
Route::get('user/payment-deposit/{id}', [\App\Http\Controllers\Frontend\PaymentDepositController::class, 'show'])->name('user.payment-deposit.show');

// Route::post('/ib/transfer/balance', 'IBController@ibTransferBalance')->name('user.ib.transfer.balance');

//Route::group(['middleware' => ['IB']], function() {
//    Route::get('user/ib-program/create', [IBController::class, 'create'])->name('user.ib-program.create');
//    Route::post('user/ib-program/store', [IBController::class, 'store'])->name('user.ib-program.store');
//
//});

Route::get('user/transfer', [TransferController::class, 'index'])->name('user.transfer');


// User-side branch form submission (modal on dashboard)
Route::post('user/branch-form/submit', [UserBranchFormController::class, 'submit'])->middleware(['auth'])->name('user.branch-form.submit');

Route::get('user/offers', [OffersController::class, 'index'])->name('user.offers');

Route::get('user/agreements', function () {
    $documentLinks = App\Models\DocumentLink::where('status', 1)->get();
    return view('frontend::user.setting.agreements.index', compact('documentLinks'));
})->name('user.agreements');

Route::get('client-fund-safety', function () {
    return view('frontend::user.client_fund_safety');
})->name('user.client-fund-safety');

Route::get('user/margin-account', function () {
    return view('frontend::user.setting.margin.index');
})->name('user.margin-account');

Route::get('get/account/{login}', function ($login) {
    //    dd($login);
    // Your custom logic here


});

Route::get('user/platform', function () {
    return view('frontend.default.terminal.index');
})->name('user.platform');


Route::get('user/fund-board', function () {
    return view('frontend.default.fund_board.index');
})->name('user.fund-board');

Route::get('user/fund/plans', function () {
    return view('frontend.default.fund_board.plans');
})->name('user.fund.plans');

Route::get('user/fund/details', function () {
    return view('frontend.default.fund_board.plan_details');
})->name('user.fund.details');

Route::get('user/fund/detail', function () {
    return view('frontend.default.fund_board.detail');
})->name('user.fund.detail');

Route::get('user/downloads', function () {
    return view('frontend::user.downloads');
})->name('user.downloads');

Route::get('user/economic_calendar', function () {
    return view('frontend::user.economic_calendar');
})->name('user.economic_calendar');

Route::get('user/provider_access', function () {

    return view('frontend.prime_x.copy_trading.provider_access');
})->name('user.provider_access')->middleware('secure_header');

Route::get('user/follower_access', function () {
    return view('frontend::copy_trading.follower_access');
})->name('user.follower_access')->middleware('secure_header');

Route::get('user/ratings', function () {
    return view('frontend::copy_trading.ratings');
})->name('user.ratings')->middleware('secure_header');

Route::post('/telegram/webhook', [TelegramController::class, 'webhook']);


Route::get('user/partner/dashboard', function () {
    return view('frontend::partner.dashboard');
});

Route::get('user/partner/accounts', function () {
    return view('frontend::partner.accounts');
});

Route::get('user/partner/clients', function () {
    return view('frontend::partner.clients');
});

Route::get('user/notify/success', function () {
    return view('frontend::common.success');
});

Route::get('user/notify/canceled', function () {
    return view('frontend::common.canceled');
});

Route::get('user/notify/failed', function () {
    return view('frontend::common.error');
});

Route::get('user/webterminal', function () {
    return view('frontend::webterminal.index');
})->name('webterminal');

Route::post('user/kyc/status', [SumsubController::class, 'UpdateKycStatus'])->name('user.kyc.status');

// Veriff KYC Routes
Route::get('user/veriff/kyc', [\App\Http\Controllers\VeriffController::class, 'advanceKyc'])->name('user.kyc.veriff');
Route::post('user/veriff/kyc/status', [\App\Http\Controllers\VeriffController::class, 'updateKycStatus'])->name('user.kyc.veriff.status');

Route::view('login-2', 'frontend::auth.login-2');
Route::view('forgot-password-2', 'frontend::auth.forgot-password-2');
Route::view('verify-email-2', 'frontend::auth.verify-email-2');
Route::view('register-2', 'frontend::auth.register-2');


// Webhook Routers
Route::post('/webhook/{provider}/{action?}', [WebhookController::class, 'handle'])->name('webhook.handle');
//https://demo.brokeret.com/webhook/sumsub   for sumsub webhook receive

Route::post('webhook/zeptomail', [WebhookController::class, 'handle'])->defaults('provider', 'zeptomail');




