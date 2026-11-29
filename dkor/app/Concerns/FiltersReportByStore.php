<?php

namespace App\Concerns;

use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;

/**
 * Rapport filtrable par magasin (ADR 0013) : avec stores.all, un filtre optionnel (vide : tous les magasins); sans,
 * toujours le magasin d'appartenance de l'usager, quel que soit le filtre reçu.
 *
 * @property string $storeFilter
 */
trait FiltersReportByStore
{
    /**
     * Magasin retenu par le rapport; null pour tous les magasins.
     */
    protected function reportStoreId(): ?int
    {
        $user = auth()->user();

        if (! $user->hasAllStores()) {
            return $user->store_id ?? 0;
        }

        return filled($this->storeFilter) ? (int) $this->storeFilter : null;
    }

    /**
     * Magasins offerts dans le filtre, seulement avec stores.all.
     *
     * @return Collection<int, Store>
     */
    protected function filterableStores(): Collection
    {
        return auth()->user()->hasAllStores() ? Store::query()->orderBy('name')->get() : new Collection;
    }
}
