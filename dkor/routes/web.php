<?php

use App\Enums\StoreType;
use App\Http\Controllers\CustomerOrderPrintController;
use App\Http\Controllers\DeliverySignatureController;
use App\Http\Controllers\LabelPrintController;
use App\Http\Controllers\ProductLabelController;
use App\Http\Controllers\SessionLockController;
use App\Http\Controllers\SupplierOrderPrintController;
use App\Livewire\Accounting\Collections;
use App\Livewire\Accounting\Invoices\Create as InvoiceCreate;
use App\Livewire\Accounting\Invoices\Form as InvoiceForm;
use App\Livewire\Accounting\Invoices\Index as InvoicesIndex;
use App\Livewire\Accounting\Invoices\Show as InvoiceShow;
use App\Livewire\Accounting\Journal;
use App\Livewire\Accounting\Ledger;
use App\Livewire\Accounting\Payables;
use App\Livewire\Accounting\Payroll;
use App\Livewire\Accounting\Receivables;
use App\Livewire\Accounting\Settings as AccountingSettings;
use App\Livewire\Accounting\Statements;
use App\Livewire\Admin\Permissions;
use App\Livewire\Admin\Positions;
use App\Livewire\Admin\Roles;
use App\Livewire\Catalog\Classification;
use App\Livewire\Catalog\PriceLists;
use App\Livewire\Catalog\PriceListShow;
use App\Livewire\Catalog\Promotions;
use App\Livewire\Catalog\Services;
use App\Livewire\CustomerOrders\Index as CustomerOrdersIndex;
use App\Livewire\CustomerOrders\Show as CustomerOrderShow;
use App\Livewire\Customers\Index as CustomersIndex;
use App\Livewire\Deliveries\Index as DeliveriesIndex;
use App\Livewire\Deliveries\Mine as MyDeliveries;
use App\Livewire\Inventory\Adjustments as InventoryAdjustments;
use App\Livewire\Inventory\Counts as InventoryCounts;
use App\Livewire\Inventory\CountSheets as InventoryCountSheets;
use App\Livewire\Inventory\CountShow as InventoryCountShow;
use App\Livewire\Inventory\Movements as InventoryMovements;
use App\Livewire\Inventory\MyCountSheets;
use App\Livewire\Inventory\Transfers as InventoryTransfers;
use App\Livewire\Labels\Index as LabelsIndex;
use App\Livewire\Orders\Index as SupplierOrdersIndex;
use App\Livewire\Orders\Show as SupplierOrderShow;
use App\Livewire\Parts\Index as PartsIndex;
use App\Livewire\Parts\Show as PartShow;
use App\Livewire\Products\Index as ProductsIndex;
use App\Livewire\Products\Show as ProductShow;
use App\Livewire\Receptions\Create as ReceptionCreate;
use App\Livewire\Receptions\Index as ReceptionsIndex;
use App\Livewire\Receptions\Show as ReceptionShow;
use App\Livewire\Schedules\Appointments;
use App\Livewire\Schedules\Holidays;
use App\Livewire\Schedules\Index as SchedulesIndex;
use App\Livewire\Schedules\ScheduleEdit;
use App\Livewire\Schedules\Templates;
use App\Livewire\Shipments\Index as ShipmentsIndex;
use App\Livewire\Stats\Index as StatsIndex;
use App\Livewire\Stores\Index as StoresIndex;
use App\Livewire\Stores\Show as StoreShow;
use App\Livewire\Suppliers\Index as SuppliersIndex;
use App\Livewire\Suppliers\Show as SupplierShow;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Users\Show as UserShow;
use App\Models\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return view('login');
})->name('landing');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('home', 'home')->name('home');
    Route::get('stats', StatsIndex::class)->name('stats.index');
    Route::get('users', UsersIndex::class)->middleware('can:users.view')->name('users.index');
    Route::get('users/{user}', UserShow::class)->middleware('can:users.view')->name('users.show');

    Route::get('customers', CustomersIndex::class)->middleware('can:customers.view')->name('customers.index');

    Route::get('customer-orders', CustomerOrdersIndex::class)->middleware('can:customer_orders.view')->name('customer-orders.index');
    Route::get('customer-orders/{order}', CustomerOrderShow::class)->middleware('can:customer_orders.view')->name('customer-orders.show');
    Route::get('customer-orders/{order}/print', CustomerOrderPrintController::class)->middleware('can:customer_orders.view')->name('customer-orders.print');

    Route::get('deliveries', DeliveriesIndex::class)->middleware('can:deliveries.view')->name('deliveries.index');
    Route::get('deliveries/mine', MyDeliveries::class)->middleware('can:deliveries.handle')->name('deliveries.mine');
    Route::get('shipments', ShipmentsIndex::class)->middleware('can:shipments.manage')->name('shipments.index');
    Route::get('deliveries/{delivery}/signature', DeliverySignatureController::class)->middleware('can:customer_orders.view')->name('deliveries.signature');

    Route::get('suppliers', SuppliersIndex::class)->middleware('can:suppliers.view')->name('suppliers.index');
    Route::get('suppliers/{supplier}', SupplierShow::class)->middleware('can:suppliers.view')->name('suppliers.show');

    Route::get('supplier-orders', SupplierOrdersIndex::class)->middleware('can:supplier_orders.view')->name('supplier-orders.index');
    Route::get('supplier-orders/{order}', SupplierOrderShow::class)->middleware('can:supplier_orders.view')->name('supplier-orders.show');
    Route::get('supplier-orders/{order}/print', SupplierOrderPrintController::class)->middleware('can:supplier_orders.view')->name('supplier-orders.print');

    Route::get('receptions', ReceptionsIndex::class)->middleware('can:receptions.view')->name('receptions.index');
    Route::get('receptions/create', ReceptionCreate::class)->middleware('can:receptions.create')->name('receptions.create');
    Route::get('receptions/{reception}', ReceptionShow::class)->middleware('can:receptions.view')->name('receptions.show');

    Route::get('inventory/movements', InventoryMovements::class)->middleware('can:inventory.view')->name('inventory.movements');
    Route::get('inventory/transfers', InventoryTransfers::class)->name('inventory.transfers'); // transfers.* : vérifié par le composant
    Route::get('inventory/adjustments', InventoryAdjustments::class)->middleware('can:inventory.adjust')->name('inventory.adjustments');
    Route::get('inventory/counts', InventoryCounts::class)->middleware('can:inventory.count')->name('inventory.counts');
    Route::get('inventory/counts/{count}', InventoryCountShow::class)->middleware('can:inventory.count')->name('inventory.counts.show');
    Route::get('inventory/counts/{count}/sheets', InventoryCountSheets::class)->middleware('can:inventory.supervise')->name('inventory.counts.sheets');
    Route::get('inventory/my-counts', MyCountSheets::class)->middleware('can:inventory.count')->name('inventory.my-counts');
    Route::get('inventory/zones', function () {
        $storeId = auth()->user()->store_id ?? Store::query()->where('type', StoreType::Physical)->orderBy('id')->value('id');

        abort_if($storeId === null, 404);

        return redirect()->route('stores.show', ['store' => $storeId, 'tab' => 'locations']);
    })->middleware('can:inventory.supervise')->name('inventory.zones');

    Route::get('products', ProductsIndex::class)->middleware('can:products.view')->name('products.index');
    Route::get('products/{product}', ProductShow::class)->middleware('can:products.view')->name('products.show');
    Route::get('products/{product}/label', ProductLabelController::class)->middleware('can:products.view')->name('products.label');
    Route::get('labels', LabelsIndex::class)->middleware('can:labels.view')->name('labels.index');
    Route::get('labels/print', LabelPrintController::class)->middleware('can:labels.print')->name('labels.print');

    Route::get('parts', PartsIndex::class)->middleware('can:parts.view')->name('parts.index');
    Route::get('parts/{part}', PartShow::class)->middleware('can:parts.view')->name('parts.show');

    Route::get('catalog/classification', Classification::class)->name('catalog.classification');
    Route::get('catalog/services', Services::class)->middleware('can:services.view')->name('catalog.services');
    Route::get('catalog/promotions', Promotions::class)->middleware('can:promotions.view')->name('catalog.promotions');
    Route::get('catalog/price-lists', PriceLists::class)->middleware('can:price_lists.view')->name('catalog.price-lists');
    Route::get('catalog/price-lists/{priceList}', PriceListShow::class)->middleware('can:price_lists.view')->name('catalog.price-lists.show');

    Route::get('accounting/invoices', InvoicesIndex::class)->middleware('can:invoices.view')->name('accounting.invoices');
    Route::get('accounting/invoices/receptions/{reception}', InvoiceForm::class)->middleware('can:invoices.view')->name('accounting.invoices.reception');
    Route::get('accounting/invoices/create', InvoiceCreate::class)->middleware('can:invoices.create')->name('accounting.invoices.create');
    Route::get('accounting/invoices/{invoice}', InvoiceShow::class)->whereNumber('invoice')->middleware('can:invoices.view')->name('accounting.invoices.show');
    Route::get('accounting/invoices/orders/{order}', InvoiceForm::class)->middleware('can:invoices.view')->name('accounting.invoices.order');
    Route::get('accounting/payroll', Payroll::class)->middleware('can:payroll.view')->name('accounting.payroll');
    Route::get('accounting/settings', AccountingSettings::class)->name('accounting.settings');
    Route::redirect('accounting/payment-methods', '/accounting/settings?tab=payment-methods')->name('accounting.payment-methods');
    Route::redirect('accounting/taxes', '/accounting/settings?tab=taxes')->name('accounting.taxes');
    Route::redirect('accounting/currencies', '/accounting/settings?tab=currencies')->name('accounting.currencies');
    Route::get('accounting/ledger', Ledger::class)->middleware('can:ledger.view')->name('accounting.ledger');
    Route::get('accounting/statements', Statements::class)->middleware('can:ledger.view')->name('accounting.statements');
    Route::get('accounting/journal', Journal::class)->middleware('can:ledger.view')->name('accounting.journal');
    Route::get('accounting/payables', Payables::class)->middleware('can:supplier_payments.view')->name('accounting.payables');
    Route::get('accounting/receivables', Receivables::class)->middleware('can:receivables.view')->name('accounting.receivables');
    Route::get('accounting/collections', Collections::class)->middleware('can:receivables.view')->name('accounting.collections');

    Route::get('stores', StoresIndex::class)->middleware('can:stores.view')->name('stores.index');
    Route::get('stores/{store}', StoreShow::class)->name('stores.show'); // stores.view ou inventory.supervise : vérifié par le composant

    Route::get('admin/positions', Positions::class)->middleware('can:positions.manage')->name('admin.positions');
    Route::get('admin/roles', Roles::class)->middleware('can:roles.manage')->name('admin.roles');
    Route::get('admin/permissions', Permissions::class)->middleware('can:permissions.manage')->name('admin.permissions');

    Route::get('schedules', SchedulesIndex::class)->middleware('can:schedules.view')->name('schedules.index');
    Route::get('schedules/schedule-edit', ScheduleEdit::class)->middleware('can:schedule_management.view')->name('schedules.schedule-edit');
    Route::get('schedules/appointments', Appointments::class)->middleware('can:appointments.view')->name('schedules.appointments');
    Route::get('schedules/templates', Templates::class)->middleware('can:schedule_templates.view')->name('schedules.templates');
    Route::get('schedules/holidays', Holidays::class)->middleware('can:holidays.view')->name('schedules.holidays');
});

Route::middleware('auth')->controller(SessionLockController::class)->group(function () {
    Route::get('lock', 'show')->name('session-lock.show');
    Route::post('lock', 'lock')->name('session-lock.lock');
    Route::post('lock/unlock', 'unlock')->name('session-lock.unlock');
    Route::post('lock/heartbeat', 'heartbeat')->name('session-lock.heartbeat');
});

require __DIR__.'/settings.php';
