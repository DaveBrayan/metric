@extends('layouts.app')

@section('title', 'Papelera de Mediciones — Metric v2')

@section('content')
<div class="projects-wrapper" style="padding: 24px 28px;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                </svg>
                <span>Papelera de Reciclaje de Mediciones</span>
            </h1>
            <p style="margin: 4px 0 0 0; font-size: 13px; color: #475569;">
                Los registros eliminados se conservan aquí para poder restaurarse antes de su borrado permanente.
            </p>
        </div>

        <form method="GET" action="{{ route('trash.index') }}" style="display: flex; align-items: center; gap: 10px;">
            <select name="tipo" onchange="this.form.submit()" style="padding: 8px 12px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 13px; font-weight: 600; color: #0f172a; background: #fff;">
                <option value="todos" {{ $selectedType === 'todos' ? 'selected' : '' }}>Todos los módulos</option>
                @foreach($registry as $k => $meta)
                    <option value="{{ $k }}" {{ $selectedType === $k ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                @endforeach
            </select>
            <a href="{{ route('modules.index') }}" class="btn-secondary-subtle" style="text-decoration: none;">
                Volver a Módulos
            </a>
        </form>
    </div>

    @if(session('success'))
        <div style="margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-weight: 600; font-size: 13px;">
            {{ session('success') }}
        </div>
    @endif

    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 16px rgba(15, 28, 46, 0.04);">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left; color: #475569; font-size: 12px; text-transform: uppercase;">
                    <th style="padding: 12px 16px;">Módulo</th>
                    <th style="padding: 12px 16px;">Proyecto</th>
                    <th style="padding: 12px 16px;">Punto / Registro</th>
                    <th style="padding: 12px 16px;">Área / Puesto</th>
                    <th style="padding: 12px 16px;">Eliminado</th>
                    <th style="padding: 12px 16px; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 16px; font-weight: 700; color: #0284c7;">{{ $item['type_label'] }}</td>
                        <td style="padding: 12px 16px; color: #0f172a;">{{ $item['project_name'] }}</td>
                        <td style="padding: 12px 16px; font-weight: 700;">{{ $item['point_label'] }}</td>
                        <td style="padding: 12px 16px; color: #475569;">{{ $item['area_label'] }}</td>
                        <td style="padding: 12px 16px; color: #64748b;">{{ $item['deleted_at'] }}</td>
                        <td style="padding: 12px 16px; text-align: right;">
                            <div style="display: inline-flex; gap: 8px;">
                                <form method="POST" action="{{ route('trash.restore', [$item['type_key'], $item['id']]) }}">
                                    @csrf
                                    <button type="submit" style="padding: 6px 12px; border-radius: 8px; border: 1px solid #86efac; background: #f0fdf4; color: #166534; font-weight: 700; font-size: 12px; cursor: pointer;">
                                        Restaurar
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('trash.force-delete', [$item['type_key'], $item['id']]) }}" onsubmit="return confirm('¿Eliminar definitivamente este registro? Esta acción no se puede deshacer.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="padding: 6px 12px; border-radius: 8px; border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c; font-weight: 700; font-size: 12px; cursor: pointer;">
                                        Eliminar Permanente
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 36px; text-align: center; color: #64748b; font-weight: 600;">
                            La papelera de mediciones está vacía.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
