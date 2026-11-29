<?php

namespace Database\Seeders;

use App\Models\CustomerPaymentMethod;
use App\Models\LedgerAccount;
use App\Models\MerchantPaymentMethod;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    /**
     * Données dont l'application a besoin pour fonctionner : permissions, rôles par défaut (config/access.php)
     * mode de paiement « Comptant », service « Frais d'expédition », comptes système du grand livre et modes de paiement
     * marchands de référence (chèque, chèque USD, virement, carte de crédit, prélèvement). Sans effet
     * sur ce qui existe déjà; utilisé aussi par les tests.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        CustomerPaymentMethod::cash();
        Service::shippingFee();
        LedgerAccount::ensureSystemAccounts();
        MerchantPaymentMethod::ensureReferenceMethods();
    }
}
