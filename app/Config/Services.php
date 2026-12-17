<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function activeTenantResolver(bool $getShared = true): \App\Modules\Tenancy\Services\ActiveTenantResolver
    {
        if ($getShared) {
            return static::getSharedInstance('activeTenantResolver');
        }

        return new \App\Modules\Tenancy\Services\ActiveTenantResolver(db_connect(), service('session'));
    }

    public static function adminAuditService(bool $getShared = true): \App\Modules\Administration\Services\AdminAuditService
    {
        if ($getShared) {
            return static::getSharedInstance('adminAuditService');
        }

        return new \App\Modules\Administration\Services\AdminAuditService(
            new \App\Modules\Administration\Repositories\AdminAuditRepository(db_connect()),
        );
    }

    public static function financialEntryService(bool $getShared = true): \App\Modules\Finance\Services\FinancialEntryService
    {
        if ($getShared) {
            return static::getSharedInstance('financialEntryService');
        }

        return new \App\Modules\Finance\Services\FinancialEntryService(
            new \App\Modules\Finance\Repositories\FinancialEntryRepository(db_connect()),
        );
    }

    public static function paymentAdjustmentService(bool $getShared = true): \App\Modules\Finance\Services\PaymentAdjustmentService
    {
        if ($getShared) {
            return static::getSharedInstance('paymentAdjustmentService');
        }

        $connection = db_connect();

        return new \App\Modules\Finance\Services\PaymentAdjustmentService(
            $connection,
            new \App\Modules\Finance\Repositories\PaymentAdjustmentRepository($connection),
            new \App\Modules\Finance\Services\PaymentAmount(),
            new \App\Modules\Finance\Services\PaymentBalanceCalculator(),
            new \App\Modules\Finance\Services\PaymentAdjustmentLimitCalculator(),
        );
    }

    public static function preorderDownPaymentAdjustmentService(bool $getShared = true): \App\Modules\Finance\Services\PreorderDownPaymentAdjustmentService
    {
        if ($getShared) {
            return static::getSharedInstance('preorderDownPaymentAdjustmentService');
        }

        $connection = db_connect();

        return new \App\Modules\Finance\Services\PreorderDownPaymentAdjustmentService(
            $connection,
            new \App\Modules\Finance\Repositories\PreorderDownPaymentAdjustmentRepository($connection),
            new \App\Modules\Finance\Services\PaymentAmount(),
            new \App\Modules\Finance\Services\PaymentBalanceCalculator(),
            new \App\Modules\Finance\Services\PreorderDownPaymentLimitCalculator(),
        );
    }

    public static function preorderService(bool $getShared = true): \App\Modules\Preorders\Services\PreorderService
    {
        if ($getShared) {
            return static::getSharedInstance('preorderService');
        }

        $connection = db_connect();

        return new \App\Modules\Preorders\Services\PreorderService(
            new \App\Modules\Preorders\Repositories\PreorderRepository($connection),
            new \App\Infrastructure\Database\TransactionManager($connection),
        );
    }

    public static function exploreService(bool $getShared = true): \App\Modules\Explore\Services\ExploreService
    {
        if ($getShared) {
            return static::getSharedInstance('exploreService');
        }

        return new \App\Modules\Explore\Services\ExploreService(
            new \App\Modules\Explore\Repositories\ExploreRepository(db_connect()),
        );
    }

    public static function purchaseService(bool $getShared = true): \App\Modules\Purchases\Services\PurchaseService
    {
        if ($getShared) {
            return static::getSharedInstance('purchaseService');
        }

        $connection = db_connect();

        return new \App\Modules\Purchases\Services\PurchaseService(
            $connection,
            new \App\Modules\Catalog\Services\CatalogService($connection),
        );
    }

    public static function garageItemService(bool $getShared = true): \App\Modules\Garage\Services\GarageItemService
    {
        if ($getShared) {
            return static::getSharedInstance('garageItemService');
        }

        $connection = db_connect();

        return new \App\Modules\Garage\Services\GarageItemService(
            new \App\Modules\Garage\Models\GarageItemModel(),
            new \App\Modules\Garage\Models\GaragePaymentModel(),
            new \App\Modules\Sellers\Models\SellerModel(),
            new \App\Modules\Catalog\Services\CatalogService($connection),
        );
    }

    public static function directPurchaseFinanceEntryFactory(bool $getShared = true): \App\Modules\Finance\Services\DirectPurchaseFinanceEntryFactory
    {
        if ($getShared) {
            return static::getSharedInstance('directPurchaseFinanceEntryFactory');
        }

        return new \App\Modules\Finance\Services\DirectPurchaseFinanceEntryFactory();
    }

    public static function investmentEntryService(bool $getShared = true): \App\Modules\Finance\Services\InvestmentEntryService
    {
        if ($getShared) {
            return static::getSharedInstance('investmentEntryService');
        }

        return new \App\Modules\Finance\Services\InvestmentEntryService(
            new \App\Modules\Finance\Repositories\InvestmentEntryRepository(db_connect()),
            static::directPurchaseFinanceEntryFactory(false),
        );
    }

    public static function shipmentService(bool $getShared = true): \App\Modules\Deliveries\Services\ShipmentService
    {
        if ($getShared) {
            return static::getSharedInstance('shipmentService');
        }

        return new \App\Modules\Deliveries\Services\ShipmentService(
            db_connect(),
            new \App\Modules\Deliveries\Services\WoncaTrackingClient(service('curlrequest'), (string) env('WONKA_KEY', '')),
        );
    }

    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */
}
