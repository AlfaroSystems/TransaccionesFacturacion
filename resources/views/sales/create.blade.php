@extends('layouts.app')
@section('title', 'Nueva Venta')
@section('content')
<div class="animate-fade-in duration-300" x-data="pos()">
    <header class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-primary dark:text-accent tracking-tight">Nueva Venta</h1>
            <p class="text-slate-400 text-sm font-semibold mt-1">Venta de mostrador — se descuenta el inventario al finalizar (PEPS).</p>
        </div>
        <x-ui.button :href="route('sales.index')" variant="secondary" icon="arrow-left">Volver</x-ui.button>
    </header>

    @if ($errors->any())
        <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if($products->isEmpty())
        <div class="p-6 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 font-semibold">
            No hay productos con precio de venta asignado. Asigne precios en el módulo <a href="{{ route('prices.index') }}" class="underline">Precios</a> antes de vender.
        </div>
    @else
    <form action="{{ route('sales.store') }}" method="POST" @submit="prepare">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Columna izquierda: productos --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="ui-surface p-4">
                    <label class="ui-label">Buscar producto</label>
                    <div class="relative">
                        <input type="text" x-model="search" @focus="openList = true" @click.away="openList = false"
                            @keydown.enter.prevent="scan()"
                            placeholder="Escanear código de barras, o buscar por nombre / SKU / código..."
                            class="ui-input">
                        <div x-show="openList && filtered.length" class="absolute z-30 left-0 right-0 mt-1 bg-surface border border-line rounded-xl shadow-xl max-h-64 overflow-y-auto">
                            <template x-for="p in filtered" :key="p.id">
                                <button type="button" @click="addProduct(p)" class="w-full text-left px-4 py-2.5 hover:bg-slate-50 flex items-center justify-between">
                                    <span class="text-sm font-semibold text-slate-700"><span x-text="p.name"></span>
                                        <span class="text-xs text-slate-400" x-text="p.sku"></span></span>
                                    <span class="text-xs text-slate-400" x-text="p.presentations.length + (p.presentations.length === 1 ? ' presentación' : ' presentaciones')"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="ui-surface overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider bg-slate-50">
                                <th class="py-2 px-4">Producto</th>
                                <th class="py-2 px-3 w-24 text-center">Cant.</th>
                                <th class="py-2 px-3 w-28 text-right">Precio</th>
                                <th class="py-2 px-3 w-28 text-right">Desc.</th>
                                <th class="py-2 px-3 w-28 text-right">Total</th>
                                <th class="py-2 px-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(line, i) in cart" :key="line.id">
                                <tr class="border-t border-line">
                                    <td class="py-2 px-4 font-semibold text-slate-700">
                                        <div x-text="line.name"></div>
                                        <select x-model.number="line.presId" @change="onPresChange(line)" class="mt-1 px-2 py-1 rounded-lg border border-line bg-surface text-body text-xs">
                                            <template x-for="pr in line.presentations" :key="pr.id">
                                                <option :value="pr.id" x-text="pr.name + ' · $' + pr.price.toFixed(2)"></option>
                                            </template>
                                        </select>
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <input type="number" min="1" step="1" inputmode="numeric" x-model.number="line.qty"
                                            @input="line.qty = line.qty.toString().replace(/[^0-9]/g,'')"
                                            @blur="line.qty = Math.max(1, Math.floor(Number(line.qty) || 1))"
                                            class="w-20 px-2 py-1.5 rounded-lg border border-line bg-surface text-body text-sm text-center">
                                    </td>
                                    <td class="py-2 px-3 text-right text-slate-600" x-text="'$ ' + line.price.toFixed(2)"></td>
                                    <td class="py-2 px-3 text-right">
                                        <input type="number" min="0" step="0.01" x-model.number="line.discount"
                                            class="w-20 px-2 py-1.5 rounded-lg border border-line text-sm text-right">
                                    </td>
                                    <td class="py-2 px-3 text-right font-bold text-slate-800" x-text="'$ ' + lineSubtotal(line).toFixed(2)"></td>
                                    <td class="py-2 px-2 text-center">
                                        <button type="button" @click="cart.splice(i,1)" class="text-rose-500 hover:text-rose-700 font-bold">✕</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="!cart.length">
                                <td colspan="6" class="py-8 text-center text-slate-400 font-semibold">Busque y agregue productos a la venta.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Columna derecha: datos y totales --}}
            <div class="space-y-4">
                <div class="ui-surface p-4 space-y-4">
                    @if($branches->count() > 1)
                        <div>
                            <label class="ui-label">Sucursal *</label>
                            <select name="id_branch" class="w-full px-4 py-2.5 rounded-xl border border-line text-sm">
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id_branch }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="id_branch" value="{{ $branches->first()->id_branch ?? '' }}">
                        <p class="text-xs font-semibold text-slate-500">Sucursal: <span class="font-bold text-slate-700">{{ $branches->first()->name ?? '—' }}</span></p>
                    @endif

                    {{-- Comprador (contacto para el comprobante) --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="ui-label">Primer nombre *</label>
                            <input type="text" name="buyer_first_name" value="{{ old('buyer_first_name') }}" maxlength="100" required class="ui-input">
                        </div>
                        <div>
                            <label class="ui-label">Primer apellido *</label>
                            <input type="text" name="buyer_last_name" value="{{ old('buyer_last_name') }}" maxlength="100" required class="ui-input">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="ui-label">Teléfono</label>
                            <input type="text" name="buyer_phone" value="{{ old('buyer_phone') }}" maxlength="30" class="ui-input">
                        </div>
                        <div>
                            <label class="ui-label">Correo *</label>
                            <input type="email" name="buyer_email" value="{{ old('buyer_email') }}" maxlength="255" required class="ui-input" placeholder="Para el comprobante">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="ui-label">Documento *</label>
                            <select name="document_type" x-model="documentType" class="w-full px-3 py-2.5 rounded-xl border border-line text-sm">
                                <option value="invoice">Factura</option>
                                <option value="ccf">Crédito Fiscal</option>
                            </select>
                        </div>
                        <div>
                            <label class="ui-label">Forma de pago *</label>
                            <select name="payment_method" x-model="paymentMethod" class="w-full px-3 py-2.5 rounded-xl border border-line text-sm">
                                <option value="cash">Efectivo</option>
                                <option value="credit_card">Tarjeta</option>
                                <option value="check">Cheque</option>
                            </select>
                        </div>
                    </div>
                    {{-- Datos del pago (tarjeta/cheque) --}}
                    <div x-show="paymentMethod !== 'cash'" x-cloak class="space-y-3 p-3 rounded-xl bg-sunken/50 border border-line">
                        <div>
                            <label class="ui-label">Referencia / Autorización *</label>
                            <input type="text" name="payment_reference" maxlength="100" class="w-full px-4 py-2.5 rounded-xl border border-line text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="ui-label">Banco</label>
                                <input type="text" name="payment_bank" maxlength="100" class="w-full px-4 py-2.5 rounded-xl border border-line text-sm">
                            </div>
                            <div>
                                <label class="ui-label">Nº comprobante/cheque</label>
                                <input type="text" name="payment_document_number" maxlength="100" class="w-full px-4 py-2.5 rounded-xl border border-line text-sm">
                            </div>
                        </div>
                    </div>
                    {{-- Datos fiscales del receptor (solo Crédito Fiscal) --}}
                    <div x-show="documentType === 'ccf'" x-cloak class="space-y-3 p-3 rounded-xl bg-sunken/50 border border-line">
                        <p class="text-xs font-bold text-primary dark:text-accent uppercase tracking-wider">Datos del receptor (Crédito Fiscal)</p>
                        <div>
                            <label class="ui-label">Razón social *</label>
                            <input type="text" name="receptor_business_name" value="{{ old('receptor_business_name') }}" maxlength="255" class="ui-input">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="ui-label">NRC *</label>
                                <input type="text" name="receptor_nrc" value="{{ old('receptor_nrc') }}" maxlength="50" class="ui-input">
                            </div>
                            <div>
                                <label class="ui-label">Tipo doc.</label>
                                <select name="receptor_document_type" class="ui-input">
                                    <option value="nit" @selected(old('receptor_document_type') === 'nit')>NIT</option>
                                    <option value="dui" @selected(old('receptor_document_type') === 'dui')>DUI</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="ui-label">NIT / DUI *</label>
                            <input type="text" name="receptor_document_number" value="{{ old('receptor_document_number') }}" maxlength="50" class="ui-input">
                        </div>
                        <div>
                            <label class="ui-label">Giro / Actividad económica *</label>
                            <input type="text" name="receptor_line" value="{{ old('receptor_line') }}" maxlength="255" class="ui-input">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="ui-label">Departamento *</label>
                                <select name="receptor_id_department" id="receptor_id_department" class="ui-input">
                                    <option value="">Seleccione</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id_department }}" @selected(old('receptor_id_department') == $dept->id_department)>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">Municipio *</label>
                                <select name="receptor_id_municipality" id="receptor_id_municipality" class="ui-input">
                                    <option value="">Seleccione</option>
                                    @foreach($municipalities as $muni)
                                        <option value="{{ $muni->id_municipality }}" data-parent="{{ $muni->id_department }}" @selected(old('receptor_id_municipality') == $muni->id_municipality)>{{ $muni->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="ui-label">Distrito *</label>
                                <select name="receptor_id_district" id="receptor_id_district" class="ui-input">
                                    <option value="">Seleccione</option>
                                    @foreach($districts as $dist)
                                        <option value="{{ $dist->id_district }}" data-parent="{{ $dist->id_municipality }}" @selected(old('receptor_id_district') == $dist->id_district)>{{ $dist->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">Dirección *</label>
                                <input type="text" name="receptor_address" value="{{ old('receptor_address') }}" maxlength="255" class="ui-input">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="ui-label">IVA (%)</label>
                        <input type="number" name="tax_rate" x-model.number="taxRate" min="0" max="100" step="0.01"
                            class="w-full px-4 py-2.5 rounded-xl border border-line text-sm">
                    </div>
                </div>

                <div class="ui-surface p-4 space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500 font-semibold">Subtotal</span><span class="font-bold" x-text="'$ ' + totals.subtotal.toFixed(2)"></span></div>
                    <div class="flex justify-between"><span class="text-slate-500 font-semibold">IVA</span><span class="font-bold" x-text="'$ ' + totals.tax.toFixed(2)"></span></div>
                    <div class="flex justify-between text-base pt-2 border-t"><span class="text-slate-700 font-extrabold">Total</span><span class="font-extrabold text-primary dark:text-accent" x-text="'$ ' + totals.total.toFixed(2)"></span></div>
                    <button type="submit" :disabled="!cart.length"
                        class="w-full mt-3 px-5 py-3 rounded-xl bg-customTeal-800 hover:bg-customTeal-500 disabled:opacity-50 text-white font-bold text-sm transition-all">
                        Finalizar venta
                    </button>
                </div>
            </div>
        </div>

        {{-- Líneas enviadas al servidor --}}
        <template x-for="(line, i) in cart" :key="'h'+line.id">
            <div>
                <input type="hidden" :name="`lines[${i}][id_product_presentation]`" :value="line.presId">
                <input type="hidden" :name="`lines[${i}][quantity]`" :value="line.qty">
                <input type="hidden" :name="`lines[${i}][discount]`" :value="line.discount || 0">
            </div>
        </template>
    </form>
    @endif
</div>

<script>
    // --- Cascada Departamento → Municipio → Distrito del receptor (Crédito Fiscal) ---
    function setupCustomerGeo(prefix) {
        const deptSelect = document.getElementById(prefix + 'id_department');
        const muniSelect = document.getElementById(prefix + 'id_municipality');
        const distSelect = document.getElementById(prefix + 'id_district');
        if (!deptSelect || !muniSelect || !distSelect) return;
        const allMunis = Array.from(muniSelect.options).filter(o => o.value !== '');
        const allDists = Array.from(distSelect.options).filter(o => o.value !== '');
        function filterMunis() {
            const deptId = deptSelect.value;
            muniSelect.innerHTML = '<option value="">Seleccione municipio</option>';
            distSelect.innerHTML = '<option value="">Seleccione distrito</option>';
            allMunis.filter(o => o.getAttribute('data-parent') === deptId).forEach(o => muniSelect.appendChild(o.cloneNode(true)));
        }
        function filterDists() {
            const muniId = muniSelect.value;
            distSelect.innerHTML = '<option value="">Seleccione distrito</option>';
            allDists.filter(o => o.getAttribute('data-parent') === muniId).forEach(o => distSelect.appendChild(o.cloneNode(true)));
        }
        deptSelect.addEventListener('change', filterMunis);
        muniSelect.addEventListener('change', filterDists);
    }
    document.addEventListener('DOMContentLoaded', function () {
        setupCustomerGeo('receptor_');
    });

    function pos() {
        return {
            products: @json($products),
            cart: [],
            search: '',
            openList: false,
            taxRate: 13,
            paymentMethod: 'cash',
            documentType: 'invoice',
            get filtered() {
                const s = this.search.trim().toLowerCase();
                if (!s) return this.products.slice(0, 20);
                return this.products.filter(p =>
                    (p.name || '').toLowerCase().includes(s) ||
                    (p.sku || '').toLowerCase().includes(s) ||
                    (p.code || '').toLowerCase().includes(s)
                ).slice(0, 20);
            },
            addProduct(p) {
                const existing = this.cart.find(l => l.id === p.id);
                if (existing) { existing.qty = Number(existing.qty) + 1; }
                else {
                    const pr = p.presentations[0];
                    this.cart.push({ id: p.id, name: p.name, sku: p.sku, presentations: p.presentations, presId: pr.id, price: pr.price, qty: 1, discount: 0 });
                }
                this.search = '';
                this.openList = false;
            },
            onPresChange(line) {
                const pr = line.presentations.find(x => x.id === Number(line.presId));
                if (pr) line.price = pr.price;
            },
            // Lectura de código de barras (escáner): Enter agrega por código/SKU exacto, o el único resultado
            scan() {
                const s = this.search.trim().toLowerCase();
                if (!s) return;
                const exact = this.products.find(p => (p.code || '').toLowerCase() === s || (p.sku || '').toLowerCase() === s);
                if (exact) { this.addProduct(exact); return; }
                if (this.filtered.length === 1) { this.addProduct(this.filtered[0]); }
            },
            lineSubtotal(line) {
                const sub = (Number(line.qty) || 0) * line.price - (Number(line.discount) || 0);
                return sub > 0 ? sub : 0;
            },
            get totals() {
                let subtotal = 0;
                this.cart.forEach(l => { subtotal += this.lineSubtotal(l); });
                const tax = subtotal * (Number(this.taxRate) || 0) / 100;
                return { subtotal, tax, total: subtotal + tax };
            },
            prepare(e) {
                if (!this.cart.length) { e.preventDefault(); }
            },
        };
    }
</script>
@endsection
