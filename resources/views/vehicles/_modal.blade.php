@php
    // Modal reutilizable de vehículo: $vehicle = null para alta, un modelo para edición.
    // Espera además $empleados y $bodegas del controlador.
    $isEdit  = (bool) $vehicle;
    $modalId = $isEdit ? 'edit-vehicle-modal-'.$vehicle->id_vehicle : 'create-vehicle-modal';
    $mt      = $isEdit ? 'edit' : 'create';

    // ¿Es este el modal que volvió con errores de validación?
    $mine = old('modal_type') === $mt && (! $isEdit || (string) old('id') === (string) $vehicle->id_vehicle);
    $val  = fn ($field, $default = null) => $mine ? old($field, $default) : $default;
    $activo = $mine ? (bool) old('is_active') : ($vehicle?->is_active ?? true);

    // Espacios de carga: los enviados (si volvió con errores), los que ya tiene, o uno vacío
    $espacios = $mine
        ? (array) (old('locations') ?: [])
        : ($isEdit
            ? $vehicle->locations->sortBy('code')->map(fn ($l) => [
                'id_vehicle_location' => $l->id_vehicle_location,
                'id_warehouse' => $l->id_warehouse,
                'code' => $l->code,
                'capacity' => $l->capacity,
                'notes' => $l->notes,
                'is_active' => $l->is_active,
            ])->values()->all()
            : []);
    if (empty($espacios)) {
        $espacios = [['id_warehouse' => null, 'code' => '', 'capacity' => 0, 'notes' => '', 'is_active' => true]];
    }
    $siguiente = count($espacios) ? max(array_keys($espacios)) + 1 : 0;

    $inp = 'w-full px-3 py-2.5 rounded-xl border border-line dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-sm';
    $lbl = 'block text-xs font-bold text-slate-400 dark:text-slate-300 uppercase tracking-wider mb-1.5';
@endphp

<div id="{{ $modalId }}" class="vehicle-modal hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-black/75 backdrop-blur-xs transition-all duration-200">
    <div class="bg-surface dark:bg-slate-800 border border-line dark:border-slate-700 rounded-3xl p-8 max-w-4xl w-full shadow-2xl relative mx-4 transform scale-95 transition-all duration-200 max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeModal('{{ $modalId }}')" class="absolute top-6 right-6 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>

        <div class="flex items-center gap-4 mb-6">
            <div class="w-12 h-12 rounded-2xl {{ $isEdit ? 'bg-customTeal-800 dark:bg-sky-600' : 'bg-blue-600 dark:bg-sky-600' }} flex items-center justify-center text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1" />
                </svg>
            </div>
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 tracking-tight">{{ $isEdit ? 'Editar Vehículo' : 'Nuevo Vehículo' }}</h2>
                <p class="text-slate-400 dark:text-slate-400 text-sm font-semibold mt-1">Vehículo y sus espacios de carga (cada espacio es una ubicación de inventario).</p>
            </div>
        </div>

        <form method="POST" action="{{ $isEdit ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" class="space-y-6">
            @csrf
            @if($isEdit) @method('PUT') @endif
            <input type="hidden" name="modal_type" value="{{ $mt }}">
            @if($isEdit)<input type="hidden" name="id" value="{{ $vehicle->id_vehicle }}">@endif

            <!-- Datos del vehículo -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="{{ $lbl }}">Placa <span class="text-rose-500">*</span></label>
                    <input type="text" name="license_plate" required maxlength="20" value="{{ $val('license_plate', $vehicle?->license_plate) }}" placeholder="P123-456" class="{{ $inp }} font-mono uppercase @if($mine) @error('license_plate') border-rose-400 @enderror @endif">
                    @if($mine) @error('license_plate') <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                </div>
                <div>
                    <label class="{{ $lbl }}">Marca <span class="text-rose-500">*</span></label>
                    <input type="text" name="brand" required maxlength="100" value="{{ $val('brand', $vehicle?->brand) }}" class="{{ $inp }} @if($mine) @error('brand') border-rose-400 @enderror @endif">
                    @if($mine) @error('brand') <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                </div>
                <div>
                    <label class="{{ $lbl }}">Modelo <span class="text-rose-500">*</span></label>
                    <input type="text" name="model" required maxlength="100" value="{{ $val('model', $vehicle?->model) }}" class="{{ $inp }} @if($mine) @error('model') border-rose-400 @enderror @endif">
                    @if($mine) @error('model') <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                </div>
                <div>
                    <label class="{{ $lbl }}">Año</label>
                    <input type="number" name="year" min="1950" max="{{ now()->year + 1 }}" value="{{ $val('year', $vehicle?->year) }}" class="{{ $inp }} @if($mine) @error('year') border-rose-400 @enderror @endif">
                    @if($mine) @error('year') <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                </div>
                <div>
                    <label class="{{ $lbl }}">Responsable</label>
                    <select name="id_responsible_employee" class="{{ $inp }} @if($mine) @error('id_responsible_employee') border-rose-400 @enderror @endif">
                        <option value="">-- Sin asignar --</option>
                        @foreach($empleados as $empleado)
                            <option value="{{ $empleado->id_employee }}" @selected((string) $val('id_responsible_employee', $vehicle?->id_responsible_employee) === (string) $empleado->id_employee)>{{ $empleado->fullName() }} ({{ $empleado->branch?->name }})</option>
                        @endforeach
                    </select>
                    @if($mine) @error('id_responsible_employee') <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-3 cursor-pointer py-2.5">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($activo) class="w-4 h-4 rounded border-slate-300 text-primary dark:text-accent">
                        <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">Vehículo activo</span>
                    </label>
                </div>
            </div>

            <!-- Espacios de carga -->
            <div class="bg-sunken rounded-2xl border border-line overflow-hidden">
                <div class="px-4 py-3 border-b border-line">
                    <h3 class="font-extrabold text-body text-sm">Espacios de carga</h3>
                    <p class="text-xs text-slate-400">Cada espacio (cajón, plataforma, compartimento) pertenece a una bodega y es una ubicación de inventario. Capacidad 0 es sin límite.</p>
                    @if($mine) @error('locations') <p class="text-rose-500 text-xs font-semibold mt-2">{{ $message }}</p> @enderror @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="bg-slate-50/80 dark:bg-slate-900/60 text-xs uppercase font-extrabold text-slate-400 dark:text-slate-500 tracking-wider border-b border-line">
                            <tr>
                                <th class="py-2.5 px-3 w-36">Código *</th>
                                <th class="py-2.5 px-3">Bodega *</th>
                                <th class="py-2.5 px-3 w-28 text-right">Capacidad</th>
                                <th class="py-2.5 px-3">Notas</th>
                                <th class="py-2.5 px-3 w-16 text-center">Activo</th>
                                <th class="py-2.5 px-3 w-10"></th>
                            </tr>
                        </thead>
                        <tbody data-espacios-body class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($espacios as $i => $espacio)
                                <tr>
                                    <td class="py-2.5 px-3">
                                        @if(! empty($espacio['id_vehicle_location']))
                                            <input type="hidden" name="locations[{{ $i }}][id_vehicle_location]" value="{{ $espacio['id_vehicle_location'] }}">
                                        @endif
                                        <input type="text" name="locations[{{ $i }}][code]" value="{{ $espacio['code'] ?? '' }}" maxlength="50" class="{{ $inp }} font-mono uppercase @if($mine) @error("locations.$i.code") border-rose-400 @enderror @endif">
                                        @if($mine) @error("locations.$i.code") <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <select name="locations[{{ $i }}][id_warehouse]" class="{{ $inp }} @if($mine) @error("locations.$i.id_warehouse") border-rose-400 @enderror @endif">
                                            <option value="">-- Elija la bodega --</option>
                                            @foreach($bodegas as $bodega)
                                                <option value="{{ $bodega->id_warehouse }}" @selected((string) ($espacio['id_warehouse'] ?? '') === (string) $bodega->id_warehouse)>{{ $bodega->name }} ({{ $bodega->branch?->name }})</option>
                                            @endforeach
                                        </select>
                                        @if($mine) @error("locations.$i.id_warehouse") <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p> @enderror @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <input type="number" min="0" name="locations[{{ $i }}][capacity]" value="{{ $espacio['capacity'] ?? 0 }}" class="{{ $inp }} text-right font-mono">
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <input type="text" name="locations[{{ $i }}][notes]" value="{{ $espacio['notes'] ?? '' }}" maxlength="500" class="{{ $inp }}">
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <input type="hidden" name="locations[{{ $i }}][is_active]" value="0">
                                        <input type="checkbox" name="locations[{{ $i }}][is_active]" value="1" @checked($espacio['is_active'] ?? true) class="w-4 h-4 rounded border-slate-300 text-primary dark:text-accent">
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <button type="button" class="espacio-quitar text-slate-400 hover:text-rose-500 font-bold" title="Quitar espacio">✕</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-line">
                    <button type="button" data-espacios-add data-next="{{ $siguiente }}" class="text-xs font-bold text-primary dark:text-accent dark:text-teal-400 hover:underline">+ Agregar espacio</button>
                </div>

                <template data-espacios-tpl>
                    <tr>
                        <td class="py-2.5 px-3"><input type="text" name="locations[__i__][code]" maxlength="50" class="{{ $inp }} font-mono uppercase"></td>
                        <td class="py-2.5 px-3">
                            <select name="locations[__i__][id_warehouse]" class="{{ $inp }}">
                                <option value="">-- Elija la bodega --</option>
                                @foreach($bodegas as $bodega)
                                    <option value="{{ $bodega->id_warehouse }}">{{ $bodega->name }} ({{ $bodega->branch?->name }})</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="py-2.5 px-3"><input type="number" min="0" name="locations[__i__][capacity]" value="0" class="{{ $inp }} text-right font-mono"></td>
                        <td class="py-2.5 px-3"><input type="text" name="locations[__i__][notes]" maxlength="500" class="{{ $inp }}"></td>
                        <td class="py-2.5 px-3 text-center">
                            <input type="hidden" name="locations[__i__][is_active]" value="0">
                            <input type="checkbox" name="locations[__i__][is_active]" value="1" checked class="w-4 h-4 rounded border-slate-300 text-primary dark:text-accent">
                        </td>
                        <td class="py-2.5 px-3 text-right"><button type="button" class="espacio-quitar text-slate-400 hover:text-rose-500 font-bold" title="Quitar espacio">✕</button></td>
                    </tr>
                </template>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-line dark:border-slate-700">
                <button type="button" onclick="closeModal('{{ $modalId }}')" class="px-6 py-2.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 rounded-full font-bold text-sm transition-all">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 bg-customTeal-800 dark:bg-sky-600 hover:bg-customTeal-500 dark:hover:bg-sky-500 text-white rounded-full font-bold text-sm shadow-md hover:shadow-lg transition-all transform active:scale-95">{{ $isEdit ? 'Guardar cambios' : 'Registrar vehículo' }}</button>
            </div>
        </form>
    </div>
</div>
