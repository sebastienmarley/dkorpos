<x-layouts::app :title="__('Home')">
    <div class="space-y-8 sm:p-6">
        <livewire:sales-stats />
        @can('schedules.view')
            <livewire:week-schedule />
        @endcan
    </div>
</x-layouts::app>
