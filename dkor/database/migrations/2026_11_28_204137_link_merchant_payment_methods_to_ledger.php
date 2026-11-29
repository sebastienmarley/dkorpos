<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les modes de paiement marchands remplacent l'enum SupplierPaymentMethod (#172, ADR 0016) : chacun porte son compte
 * du grand livre, et un paiement à un fournisseur référence son mode. Les paiements existants sont reliés au mode de
 * référence de leur ancienne valeur (même code), créé au besoin ou repris d'un mode du même nom.
 */
return new class extends Migration
{
    /** @var array<string, string> Ancienne valeur de l'enum => nom du mode de référence. */
    private const LEGACY_METHODS = [
        'cheque' => 'Chèque',
        'transfer' => 'Virement',
        'card' => 'Carte de crédit',
        'debit' => 'Prélèvement',
    ];

    public function up(): void
    {
        Schema::table('merchant_payment_methods', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('id');
            $table->foreignId('ledger_account_id')->nullable()->after('name')->constrained()->restrictOnDelete();
        });

        Schema::table('merchant_payment_methods', function (Blueprint $table) {
            $table->dropColumn('account_type_id');
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->foreignId('merchant_payment_method_id')->nullable()->after('ledger_account_id')->constrained()->restrictOnDelete();
        });

        foreach (DB::table('supplier_payments')->distinct()->pluck('method') as $method) {
            DB::table('supplier_payments')->where('method', $method)->update(['merchant_payment_method_id' => $this->legacyMethodId($method)]);
        }

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropColumn('method');
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('merchant_payment_method_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->string('method')->default('cheque')->after('paid_on');
        });

        DB::table('supplier_payments')
            ->join('merchant_payment_methods', 'merchant_payment_methods.id', '=', 'supplier_payments.merchant_payment_method_id')
            ->whereIn('merchant_payment_methods.code', array_keys(self::LEGACY_METHODS))
            ->select('supplier_payments.id', 'merchant_payment_methods.code')
            ->get()
            ->each(fn (object $row) => DB::table('supplier_payments')->where('id', $row->id)->update(['method' => $row->code]));

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_payment_method_id');
        });

        Schema::table('merchant_payment_methods', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ledger_account_id');
            $table->dropUnique(['code']);
        });

        Schema::table('merchant_payment_methods', function (Blueprint $table) {
            $table->dropColumn('code');
            $table->bigInteger('account_type_id')->nullable();
        });
    }

    /**
     * Mode de référence d'une ancienne valeur : celui qui a déjà ce code, sinon un mode du même nom, qui reçoit le code,
     * sinon un nouveau mode actif sur Encaisse CAD. Une valeur inconnue devient un mode qui porte la valeur comme nom.
     */
    private function legacyMethodId(string $method): int
    {
        $existing = DB::table('merchant_payment_methods')->where('code', $method)->value('id');

        if ($existing !== null) {
            return (int) $existing;
        }

        $name = self::LEGACY_METHODS[$method] ?? $method;
        $sameName = DB::table('merchant_payment_methods')->whereNull('code')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('id');

        if ($sameName !== null) {
            DB::table('merchant_payment_methods')->where('id', $sameName)->update(['code' => $method]);

            return (int) $sameName;
        }

        return (int) DB::table('merchant_payment_methods')->insertGetId([
            'code' => $method,
            'name' => $name,
            'ledger_account_id' => DB::table('ledger_accounts')->where('system_key', 'cash_cad')->value('id'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
