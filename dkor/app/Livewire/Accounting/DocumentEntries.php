<?php

namespace App\Livewire\Accounting;

use App\Models\CustomerOrder;
use App\Models\Reception;
use App\Models\SupplierInvoice;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Encadré « Écritures au grand livre » de la fiche d'un document (#177) : les écritures que le document et ses
 * documents liés ont passées (ADR 0016). Replié par défaut, il ne charge ses écritures qu'à l'ouverture; réservé à
 * ledger.view.
 */
class DocumentEntries extends Component
{
    public SupplierInvoice|Reception|CustomerOrder $document;

    public bool $open = false;

    public function mount(): void
    {
        $this->authorize('ledger.view');
    }

    public function toggle(): void
    {
        $this->authorize('ledger.view');

        $this->open = ! $this->open;
    }

    public function render(): View
    {
        return view('livewire.accounting.document-entries', [
            'entries' => $this->open
                ? $this->document->ledgerEntries()->with(['lines.account', 'user'])->orderBy('posted_on')->orderBy('id')->get()
                : collect(),
        ]);
    }
}
