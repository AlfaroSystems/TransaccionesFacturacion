@extends('layouts.app')
@section('title', 'Empleados')

@php
    $inputClass = 'w-full bg-slate-50 dark:bg-slate-900 border border-line dark:border-slate-700 focus:border-accent dark:focus:border-sky-500 rounded-xl px-4 py-2.5 text-sm focus:outline-hidden focus:bg-white dark:focus:bg-slate-900 transition-all text-slate-700 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-semibold';
    $labelClass = 'block text-xs font-bold text-slate-400 dark:text-slate-300 uppercase tracking-wider mb-2';
@endphp

@section('content')
<div class="w-full space-y-6 animate-fade-in duration-300">
    <!-- Encabezado -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 text-xs font-extrabold uppercase tracking-wider bg-primary-soft text-on-primary-soft dark:bg-teal-900/40 dark:text-teal-300 rounded-lg">Empresa</span>
                <span class="text-slate-400 dark:text-slate-600">•</span>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Empleados</span>
            </div>
            <h1 class="text-3xl font-extrabold text-primary dark:text-accent dark:text-teal-400 tracking-tight mt-1">Empleados</h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-0.5">Personal de las sucursales: motoristas de los traslados y responsables de los vehículos.</p>
        </div>
        @can('employees.crear')
            <x-ui.button type="button" icon="plus" onclick="openModal('create-employee-modal')">Nuevo Empleado</x-ui.button>
        @endcan
    </div>

    <!-- Filtros -->
    <div class="bg-surface dark:bg-slate-900 rounded-2xl border border-line dark:border-slate-800 shadow-xs p-4">
        <form method="GET" action="{{ route('employees.index') }}" class="flex flex-col md:flex-row gap-3 md:items-center">
            <input type="text" name="search" value="{{ $search }}" placeholder="Buscar por nombre, DUI o cargo" class="flex-1 px-3.5 py-2.5 rounded-xl border border-line dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-sm outline-hidden focus:ring-2 focus:ring-[#005e66]">
            <select name="estado" class="md:w-48 px-3 py-2.5 rounded-xl border border-line dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-sm">
                <option value="">Todos</option>
                <option value="activos" @selected($estado === 'activos')>Activos</option>
                <option value="inactivos" @selected($estado === 'inactivos')>Inactivos</option>
            </select>
            <button type="submit" class="bg-slate-800 dark:bg-slate-700 hover:bg-slate-700 dark:hover:bg-slate-600 text-white font-semibold py-2.5 px-5 rounded-xl text-sm transition-all shadow-xs">Filtrar</button>
            @if($search || $estado)
                <a href="{{ route('employees.index') }}" class="text-center text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300">Limpiar</a>
            @endif
        </form>
    </div>

    <!-- Listado -->
    <div class="bg-surface dark:bg-slate-900 rounded-2xl border border-line dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50/80 dark:bg-slate-800/80 text-xs uppercase font-extrabold text-slate-400 dark:text-slate-500 tracking-wider border-b border-line dark:border-slate-800">
                    <tr>
                        <th class="py-4 px-6">Nombre</th>
                        <th class="py-4 px-6">DUI</th>
                        <th class="py-4 px-6">Cargo</th>
                        <th class="py-4 px-6">Sucursal</th>
                        <th class="py-4 px-6">Contacto</th>
                        <th class="py-4 px-6 text-center">Vehículos</th>
                        <th class="py-4 px-6">Estado</th>
                        <th class="py-4 px-6 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($employees as $employee)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors {{ $employee->is_active ? '' : 'opacity-60' }}">
                            <td class="py-4 px-6 font-bold text-slate-800 dark:text-white">{{ $employee->fullName() }}</td>
                            <td class="py-4 px-6 font-mono text-xs">{{ $employee->dui ?? '—' }}</td>
                            <td class="py-4 px-6 text-xs">{{ $employee->position ?? '—' }}</td>
                            <td class="py-4 px-6 text-xs">{{ $employee->branch?->name }}</td>
                            <td class="py-4 px-6 text-xs">
                                <span class="block">{{ $employee->phone ?? '' }}</span>
                                <span class="block text-slate-400">{{ $employee->email ?? '' }}</span>
                            </td>
                            <td class="py-4 px-6 text-center font-mono">{{ $employee->vehicles_count }}</td>
                            <td class="py-4 px-6">
                                <span class="px-2 py-1 rounded-lg text-xs font-extrabold {{ $employee->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">{{ $employee->is_active ? 'Activo' : 'Inactivo' }}</span>
                            </td>
                            <td class="py-4 px-6 text-right whitespace-nowrap">
                                @can('employees.editar')
                                    <button type="button"
                                        onclick="openEditEmployeeModal('{{ route('employees.update', $employee) }}', {{ json_encode($employee->only(['id_employee', 'first_name', 'last_name', 'dui', 'position', 'phone', 'email', 'id_branch', 'is_active']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }})"
                                        class="text-xs font-bold text-primary dark:text-accent dark:text-teal-400 hover:underline">Editar</button>
                                @endcan
                                @can('employees.eliminar')
                                    <form method="POST" action="{{ route('employees.destroy', $employee) }}" class="inline" onsubmit="return confirm('¿Eliminar a {{ addslashes($employee->fullName()) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ml-3 text-xs font-bold text-slate-400 hover:text-rose-600">Eliminar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-16 text-center text-slate-400 text-sm">
                                {{ $search || $estado ? 'No se encontraron empleados con esos filtros.' : 'Aún no hay empleados registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->hasPages())
            <div class="px-6 py-4 border-t border-line dark:border-slate-800">{{ $employees->links() }}</div>
        @endif
    </div>
</div>

@can('employees.crear')
<!-- MODAL DE REGISTRO DE EMPLEADO -->
<div id="create-employee-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-black/75 backdrop-blur-xs transition-all duration-200">
    <div class="bg-surface dark:bg-slate-800 border border-line dark:border-slate-700 rounded-3xl p-8 max-w-2xl w-full shadow-2xl relative mx-4 transform scale-95 transition-all duration-200 max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeModal('create-employee-modal')" class="absolute top-6 right-6 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>

        <div class="flex items-center gap-4 mb-6">
            <div class="w-12 h-12 rounded-2xl bg-blue-600 dark:bg-sky-600 flex items-center justify-center text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 tracking-tight">Nuevo Empleado</h2>
                <p class="text-slate-400 dark:text-slate-400 text-sm font-semibold mt-1">Registra personal de la sucursal: motoristas y responsables de vehículos.</p>
            </div>
        </div>

        <form action="{{ route('employees.store') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="modal_type" value="create">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="create-first_name" class="{{ $labelClass }}">Nombres <span class="text-rose-500">*</span></label>
                    <input type="text" name="first_name" id="create-first_name" value="{{ old('modal_type') === 'create' ? old('first_name') : '' }}" class="{{ $inputClass }} @error('first_name') @if(old('modal_type') === 'create') border-rose-400 @endif @enderror" required>
                    @error('first_name') @if(old('modal_type') === 'create') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
                <div>
                    <label for="create-last_name" class="{{ $labelClass }}">Apellidos <span class="text-rose-500">*</span></label>
                    <input type="text" name="last_name" id="create-last_name" value="{{ old('modal_type') === 'create' ? old('last_name') : '' }}" class="{{ $inputClass }} @error('last_name') @if(old('modal_type') === 'create') border-rose-400 @endif @enderror" required>
                    @error('last_name') @if(old('modal_type') === 'create') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="create-dui" class="{{ $labelClass }}">DUI</label>
                    <input type="text" name="dui" id="create-dui" value="{{ old('modal_type') === 'create' ? old('dui') : '' }}" placeholder="00000000-0" class="{{ $inputClass }} @error('dui') @if(old('modal_type') === 'create') border-rose-400 @endif @enderror">
                    @error('dui') @if(old('modal_type') === 'create') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
                <div>
                    <label for="create-position" class="{{ $labelClass }}">Cargo</label>
                    <input type="text" name="position" id="create-position" value="{{ old('modal_type') === 'create' ? old('position') : '' }}" placeholder="Ej. Motorista" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="create-phone" class="{{ $labelClass }}">Teléfono</label>
                    <input type="text" name="phone" id="create-phone" value="{{ old('modal_type') === 'create' ? old('phone') : '' }}" placeholder="Ej. 7777-7777" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="create-email" class="{{ $labelClass }}">Correo</label>
                    <input type="email" name="email" id="create-email" value="{{ old('modal_type') === 'create' ? old('email') : '' }}" placeholder="Ej. empleado@empresa.com" class="{{ $inputClass }} @error('email') @if(old('modal_type') === 'create') border-rose-400 @endif @enderror">
                    @error('email') @if(old('modal_type') === 'create') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                <div>
                    <label for="create-id_branch" class="{{ $labelClass }}">Sucursal <span class="text-rose-500">*</span></label>
                    <select name="id_branch" id="create-id_branch" class="{{ $inputClass }} @error('id_branch') @if(old('modal_type') === 'create') border-rose-400 @endif @enderror" required>
                        <option value="">-- Elija la sucursal --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id_branch }}" @selected(old('modal_type') === 'create' && (string) old('id_branch') === (string) $branch->id_branch)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    @error('id_branch') @if(old('modal_type') === 'create') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
                <div>
                    <label class="flex items-center gap-3 cursor-pointer py-2.5">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="create-is_active" value="1" {{ old('modal_type') === 'create' ? (old('is_active') ? 'checked' : '') : 'checked' }} class="w-4 h-4 rounded border-slate-300 text-primary dark:text-accent">
                        <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">Empleado activo</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line dark:border-slate-700">
                <button type="button" onclick="closeModal('create-employee-modal')" class="px-6 py-2.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 rounded-full font-bold text-sm transition-all text-center">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 bg-customTeal-800 dark:bg-sky-600 hover:bg-customTeal-500 dark:hover:bg-sky-500 text-white rounded-full font-bold text-sm shadow-md hover:shadow-lg transition-all transform active:scale-95 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" /></svg>
                    Registrar empleado
                </button>
            </div>
        </form>
    </div>
</div>
@endcan

@can('employees.editar')
<!-- MODAL DE EDICIÓN DE EMPLEADO -->
<div id="edit-employee-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-black/75 backdrop-blur-xs transition-all duration-200">
    <div class="bg-surface dark:bg-slate-800 border border-line dark:border-slate-700 rounded-3xl p-8 max-w-2xl w-full shadow-2xl relative mx-4 transform scale-95 transition-all duration-200 max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeModal('edit-employee-modal')" class="absolute top-6 right-6 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>

        <div class="flex items-center gap-4 mb-6">
            <div class="w-12 h-12 rounded-2xl bg-customTeal-800 dark:bg-sky-600 flex items-center justify-center text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 tracking-tight">Editar Empleado</h2>
                <p class="text-slate-400 dark:text-slate-400 text-sm font-semibold mt-1">Actualiza los datos del empleado y su sucursal.</p>
            </div>
        </div>

        <form action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal_type" value="edit">
            <input type="hidden" name="id" id="edit-id" value="{{ old('modal_type') === 'edit' ? old('id') : '' }}">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="edit-first_name" class="{{ $labelClass }}">Nombres <span class="text-rose-500">*</span></label>
                    <input type="text" name="first_name" id="edit-first_name" value="{{ old('modal_type') === 'edit' ? old('first_name') : '' }}" class="{{ $inputClass }} @error('first_name') @if(old('modal_type') === 'edit') border-rose-400 @endif @enderror" required>
                    @error('first_name') @if(old('modal_type') === 'edit') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
                <div>
                    <label for="edit-last_name" class="{{ $labelClass }}">Apellidos <span class="text-rose-500">*</span></label>
                    <input type="text" name="last_name" id="edit-last_name" value="{{ old('modal_type') === 'edit' ? old('last_name') : '' }}" class="{{ $inputClass }} @error('last_name') @if(old('modal_type') === 'edit') border-rose-400 @endif @enderror" required>
                    @error('last_name') @if(old('modal_type') === 'edit') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="edit-dui" class="{{ $labelClass }}">DUI</label>
                    <input type="text" name="dui" id="edit-dui" value="{{ old('modal_type') === 'edit' ? old('dui') : '' }}" placeholder="00000000-0" class="{{ $inputClass }} @error('dui') @if(old('modal_type') === 'edit') border-rose-400 @endif @enderror">
                    @error('dui') @if(old('modal_type') === 'edit') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
                <div>
                    <label for="edit-position" class="{{ $labelClass }}">Cargo</label>
                    <input type="text" name="position" id="edit-position" value="{{ old('modal_type') === 'edit' ? old('position') : '' }}" placeholder="Ej. Motorista" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="edit-phone" class="{{ $labelClass }}">Teléfono</label>
                    <input type="text" name="phone" id="edit-phone" value="{{ old('modal_type') === 'edit' ? old('phone') : '' }}" placeholder="Ej. 7777-7777" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="edit-email" class="{{ $labelClass }}">Correo</label>
                    <input type="email" name="email" id="edit-email" value="{{ old('modal_type') === 'edit' ? old('email') : '' }}" placeholder="Ej. empleado@empresa.com" class="{{ $inputClass }} @error('email') @if(old('modal_type') === 'edit') border-rose-400 @endif @enderror">
                    @error('email') @if(old('modal_type') === 'edit') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                <div>
                    <label for="edit-id_branch" class="{{ $labelClass }}">Sucursal <span class="text-rose-500">*</span></label>
                    <select name="id_branch" id="edit-id_branch" class="{{ $inputClass }} @error('id_branch') @if(old('modal_type') === 'edit') border-rose-400 @endif @enderror" required>
                        <option value="">-- Elija la sucursal --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id_branch }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    @error('id_branch') @if(old('modal_type') === 'edit') <p class="text-rose-500 dark:text-rose-400 text-xs mt-1 font-semibold ml-2">{{ $message }}</p> @endif @enderror
                </div>
                <div>
                    <label class="flex items-center gap-3 cursor-pointer py-2.5">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="edit-is_active" value="1" class="w-4 h-4 rounded border-slate-300 text-primary dark:text-accent">
                        <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">Empleado activo</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line dark:border-slate-700">
                <button type="button" onclick="closeModal('edit-employee-modal')" class="px-6 py-2.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 rounded-full font-bold text-sm transition-all text-center">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 bg-customTeal-800 dark:bg-sky-600 hover:bg-customTeal-500 dark:hover:bg-sky-500 text-white rounded-full font-bold text-sm shadow-md hover:shadow-lg transition-all transform active:scale-95 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" /></svg>
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</div>
@endcan

@if(auth()->user()->can('employees.editar'))
<script>
    function openEditEmployeeModal(actionUrl, employee) {
        const modal = document.getElementById('edit-employee-modal');
        if (!modal) return;
        modal.querySelector('form').action = actionUrl;
        document.getElementById('edit-id').value = employee.id_employee ?? '';
        document.getElementById('edit-first_name').value = employee.first_name ?? '';
        document.getElementById('edit-last_name').value = employee.last_name ?? '';
        document.getElementById('edit-dui').value = employee.dui ?? '';
        document.getElementById('edit-position').value = employee.position ?? '';
        document.getElementById('edit-phone').value = employee.phone ?? '';
        document.getElementById('edit-email').value = employee.email ?? '';
        document.getElementById('edit-id_branch').value = employee.id_branch ?? '';
        document.getElementById('edit-is_active').checked = (employee.is_active == 1 || employee.is_active === true);
        openModal('edit-employee-modal');
    }
</script>
@endif

@if($errors->any())
<script>
    window.addEventListener('DOMContentLoaded', () => {
        @if(old('modal_type') === 'edit')
            openEditEmployeeModal("{{ route('employees.update', old('id', 0)) }}", {
                id_employee: "{{ old('id') }}",
                first_name: @json(old('first_name')),
                last_name: @json(old('last_name')),
                dui: @json(old('dui')),
                position: @json(old('position')),
                phone: @json(old('phone')),
                email: @json(old('email')),
                id_branch: "{{ old('id_branch') }}",
                is_active: "{{ old('is_active', '0') }}"
            });
        @elseif(old('modal_type') === 'create')
            openModal('create-employee-modal');
        @endif
    });
</script>
@endif
@endsection
