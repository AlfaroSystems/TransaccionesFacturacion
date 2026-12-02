@extends('layouts.app')
@section('title', 'Caja')
@section('content')
<div class="animate-fade-in">
    <header class="mb-6">
        <h1 class="text-2xl md:text-3xl font-extrabold text-primary dark:text-accent tracking-tight">Caja</h1>
        <p class="text-muted text-sm font-semibold mt-1">Turno de caja y arqueo. El punto de venta exige una caja abierta.</p>
    </header>

    @if($sucursales->isNotEmpty())
        {{-- Admin: elige de qué sucursal es la caja (el cajero solo ve la suya) --}}
        <form method="GET" action="{{ route('cash.index') }}" class="mb-5 flex items-center gap-3">
            <label class="text-xs font-bold text-muted uppercase">Sucursal</label>
            <select name="sucursal" onchange="this.form.submit()" class="ui-input w-auto">
                @foreach($sucursales as $sucursal)
                    <option value="{{ $sucursal->id_branch }}" {{ (int) $sucursalActual === (int) $sucursal->id_branch ? 'selected' : '' }}>{{ $sucursal->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    @if ($errors->any())
        <div class="mb-4 p-4 rounded-2xl bg-danger-soft border border-danger-line text-danger text-sm font-semibold">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($sinSucursal)
        <div class="p-6 rounded-2xl bg-warning-soft border border-warning-line text-warning font-semibold">Tu usuario no tiene una sucursal asignada: no puede abrir caja.</div>
    @elseif($open)
        {{-- TURNO ABIERTO --}}
        <div class="ui-surface p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
                <div>
                    <x-ui.badge tone="success">Caja abierta</x-ui.badge>
                    <h2 class="text-lg font-extrabold text-body mt-1">{{ $open->shift_code }}</h2>
                    <p class="text-xs text-muted font-semibold">Abierta {{ $open->opened_at?->format('d/m/Y H:i') }} por {{ $open->user->name ?? '—' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @can('cash.egreso')
                        <button type="button" onclick="openModal('outflow-modal')" class="px-4 py-2 rounded-xl bg-warning-soft text-warning hover:brightness-95 font-bold text-sm">Registrar egreso</button>
                    @endcan
                    @can('cash.cerrar')
                        <button type="button" onclick="openModal('close-modal')" class="px-4 py-2 rounded-xl bg-danger text-white hover:brightness-110 font-bold text-sm">Cerrar caja</button>
                    @endcan
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div class="p-3 rounded-xl bg-sunken"><span class="block text-[10px] font-bold text-muted uppercase">Apertura</span><span class="font-extrabold text-body">$ {{ number_format($open->opening_amount, 2) }}</span></div>
                <div class="p-3 rounded-xl bg-sunken"><span class="block text-[10px] font-bold text-muted uppercase">Ventas</span><span class="font-extrabold text-body">$ {{ number_format($open->total_sales, 2) }}</span></div>
                <div class="p-3 rounded-xl bg-sunken"><span class="block text-[10px] font-bold text-muted uppercase">Egresos</span><span class="font-extrabold text-body">$ {{ number_format($open->total_outflows, 2) }}</span></div>
                <div class="p-3 rounded-xl bg-success-soft"><span class="block text-[10px] font-bold text-success uppercase">Efectivo esperado</span><span class="font-extrabold text-success">$ {{ number_format($open->expectedCash(), 2) }}</span></div>
                <div class="p-3 rounded-xl bg-sunken"><span class="block text-[10px] font-bold text-muted uppercase">Efectivo</span><span class="font-bold text-body">$ {{ number_format($open->total_cash, 2) }}</span></div>
                <div class="p-3 rounded-xl bg-sunken"><span class="block text-[10px] font-bold text-muted uppercase">Tarjeta</span><span class="font-bold text-body">$ {{ number_format($open->total_card, 2) }}</span></div>
                <div class="p-3 rounded-xl bg-sunken"><span class="block text-[10px] font-bold text-muted uppercase">Cheque</span><span class="font-bold text-body">$ {{ number_format($open->total_check, 2) }}</span></div>
            </div>

            @if($open->outflows->count())
                <div class="mt-5">
                    <h3 class="text-xs font-bold text-muted uppercase mb-2">Egresos</h3>
                    <table class="w-full text-left text-sm">
                        <tbody>
                            @foreach($open->outflows as $egreso)
                                <tr class="border-b border-line">
                                    <td class="py-1.5 text-body">{{ $egreso->concept }}</td>
                                    <td class="py-1.5 text-muted text-xs">{{ $egreso->user->name ?? '' }} · {{ $egreso->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="py-1.5 text-right font-bold text-danger">$ {{ number_format($egreso->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @else
        {{-- SIN TURNO --}}
        <div class="ui-surface p-8 mb-6 text-center">
            <p class="text-muted font-semibold mb-4">No hay una caja abierta {{ $sucursales->isNotEmpty() ? 'en '.($sucursales->firstWhere('id_branch', $sucursalActual)?->name ?? 'la sucursal') : 'en tu sucursal' }}.</p>
            @can('cash.abrir')
                <button type="button" onclick="openModal('open-modal')" class="px-6 py-3 rounded-xl bg-primary hover:bg-primary-hover text-on-primary font-bold text-sm">Abrir caja</button>
            @endcan
        </div>
    @endif

    {{-- HISTORIAL --}}
    <h3 class="text-sm font-extrabold text-body mb-3">Turnos cerrados</h3>
    <section class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="pl-6">Turno</th>
                    <th class="text-right">Ventas</th>
                    <th class="text-right">Esperado</th>
                    <th class="text-right">Contado</th>
                    <th class="text-right">Diferencia</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $shift)
                    <tr>
                        <td class="pl-6 text-sm">
                            <span class="font-bold text-body">{{ $shift->shift_code }}</span>
                            <span class="block text-xs text-muted">{{ $shift->closed_at?->format('d/m/Y H:i') }}</span>
                        </td>
                        <td class="text-sm text-right">$ {{ number_format($shift->total_sales, 2) }}</td>
                        <td class="text-sm text-right text-muted">$ {{ number_format($shift->expectedCash(), 2) }}</td>
                        <td class="text-sm text-right">$ {{ number_format($shift->counted_amount, 2) }}</td>
                        <td class="text-sm text-right font-bold {{ (float) $shift->difference == 0.0 ? 'text-muted' : 'text-danger' }}">$ {{ number_format($shift->difference, 2) }}</td>
                    </tr>
                @empty
                    <x-ui.empty-state :colspan="5" icon="currency" title="Sin turnos" message="No hay turnos cerrados." />
                @endforelse
            </tbody>
        </table>
    </section>
    @if($history->hasPages())<div class="mt-4">{{ $history->links() }}</div>@endif
</div>

{{-- MODALES --}}
@can('cash.abrir')
    <div id="open-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-black/70 backdrop-blur-xs p-4">
        <div class="bg-surface rounded-3xl p-6 max-w-sm w-full pop-shadow mx-4 border border-line">
            <div class="flex items-center justify-between border-b border-line pb-4 mb-5"><h3 class="text-lg font-extrabold text-body">Abrir caja</h3><button type="button" onclick="closeModal('open-modal')" class="text-muted hover:text-body text-xl">✕</button></div>
            <form action="{{ route('cash.open') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="id_branch" value="{{ $sucursalActual }}">
                <div>
                    <label class="ui-label">Monto de apertura *</label>
                    <input type="number" step="0.01" min="0" name="opening_amount" value="0" required class="ui-input">
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-line">
                    <button type="button" onclick="closeModal('open-modal')" class="px-5 py-2.5 rounded-xl bg-sunken text-body hover:brightness-95 font-bold text-sm">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-hover text-on-primary font-bold text-sm">Abrir</button>
                </div>
            </form>
        </div>
    </div>
@endcan

@if($open)
    @can('cash.egreso')
        <div id="outflow-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-black/70 backdrop-blur-xs p-4">
            <div class="bg-surface rounded-3xl p-6 max-w-sm w-full pop-shadow mx-4 border border-line">
                <div class="flex items-center justify-between border-b border-line pb-4 mb-5"><h3 class="text-lg font-extrabold text-body">Registrar egreso</h3><button type="button" onclick="closeModal('outflow-modal')" class="text-muted hover:text-body text-xl">✕</button></div>
                <form action="{{ route('cash.outflow', $open) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="ui-label">Monto *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required class="ui-input">
                    </div>
                    <div>
                        <label class="ui-label">Concepto *</label>
                        <input type="text" name="concept" maxlength="200" required class="ui-input">
                    </div>
                    <div class="flex justify-end gap-3 pt-3 border-t border-line">
                        <button type="button" onclick="closeModal('outflow-modal')" class="px-5 py-2.5 rounded-xl bg-sunken text-body hover:brightness-95 font-bold text-sm">Cancelar</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-warning text-white hover:brightness-110 font-bold text-sm">Registrar</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    @can('cash.cerrar')
        <div id="close-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-black/70 backdrop-blur-xs p-4">
            <div class="bg-surface rounded-3xl p-6 max-w-sm w-full pop-shadow mx-4 border border-line">
                <div class="flex items-center justify-between border-b border-line pb-4 mb-5"><h3 class="text-lg font-extrabold text-body">Cerrar caja (arqueo)</h3><button type="button" onclick="closeModal('close-modal')" class="text-muted hover:text-body text-xl">✕</button></div>
                <form action="{{ route('cash.close', $open) }}" method="POST" class="space-y-4">
                    @csrf
                    <p class="text-sm text-muted">Efectivo esperado: <strong class="text-body">$ {{ number_format($open->expectedCash(), 2) }}</strong></p>
                    <div>
                        <label class="ui-label">Efectivo contado *</label>
                        <input type="number" step="0.01" min="0" name="counted_amount" required class="ui-input">
                    </div>
                    <div>
                        <label class="ui-label">Observaciones</label>
                        <input type="text" name="notes" maxlength="500" class="ui-input">
                    </div>
                    <div class="flex justify-end gap-3 pt-3 border-t border-line">
                        <button type="button" onclick="closeModal('close-modal')" class="px-5 py-2.5 rounded-xl bg-sunken text-body hover:brightness-95 font-bold text-sm">Cancelar</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-danger text-white hover:brightness-110 font-bold text-sm">Cerrar caja</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endif
@endsection
