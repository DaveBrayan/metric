<div class="illumination-table-card">
    @if(($areasWithErrorsCount ?? 0) > 0)
        <div style="margin: 14px 18px 0; padding: 11px 14px; border-radius: 10px; background: #fef2f2; border: 1.5px solid #fecaca; color: #991b1b; font-size: 12.5px; display: flex; align-items: center; gap: 8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span><strong>{{ $areasWithErrorsCount }} área(s) con datos incompletos:</strong> los ítems con campos faltantes suman 0 Mcal y deben completarse antes de cerrar el informe.</span>
        </div>
    @endif

    <div class="illumination-toolbar" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
        <div style="font-size: 12.5px; font-weight: 700; color: #475569;">
            Cálculo ponderado por <strong>Área</strong> (Peso + Producción + Almacenamiento). La macroárea es solo etiqueta de texto libre.
        </div>
        <div class="search-box-pill">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round" class="search-icon-inside">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input type="text" id="fireSearchInput" class="search-input-pill"
                placeholder="Buscar área, código, material, equipo o evaluador..."
                onkeyup="searchFireLoadLive()">
        </div>
    </div>

    <div class="table-responsive-box">
        <table class="modern-table" id="fireMasterTable">
            <thead>
                <tr>
                    <th style="width: 68px; text-align: center;">Código</th>
                    <th style="width: 105px;">Fecha / Hora</th>
                    <th style="width: 195px;">Área (Macroárea libre)</th>
                    <th style="width: 125px;">Superficie</th>
                    <th style="width: 210px;">Ítems &amp; Equipos</th>
                    <th style="width: 165px;">Ra / Qp (Mcal/m² &amp; MJ/m²)</th>
                    <th style="width: 145px;">Nivel &amp; Estado</th>
                    <th style="width: 75px; text-align: center;">Fotos</th>
                    <th style="width: 130px;">Registrado por</th>
                    <th style="width: 100px; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody id="fireTableBody">
                @forelse($measurements as $m)
                    @php
                        $searchKeywords = strtolower(
                            $m['num'] . ' ' .
                            ($m['macroarea'] ?? '') . ' ' .
                            ($m['sector_name'] ?? '') . ' ' .
                            ($m['location'] ?? '') . ' ' .
                            ($m['registered_by'] ?? '') . ' ' .
                            ($m['risk_level'] ?? '') . ' ' .
                            collect($m['items'] ?? [])->pluck('descripcion')->implode(' ') . ' ' .
                            collect($m['items'] ?? [])->pluck('referencia')->implode(' ') . ' ' .
                            collect($m['fire_equipments'] ?? [])->pluck('tipo')->implode(' ')
                        );
                        $hasErr = !empty($m['errores']);
                        $hasWarn = !empty($m['avisos']);
                    @endphp
                    <tr class="fire-data-row"
                        data-uid="{{ $m['uid'] }}"
                        data-search="{{ $searchKeywords }}">

                        <td style="font-family: 'Outfit', monospace; font-weight: 800; color: #ea580c; font-size: 13px; text-align: center;">
                            {{ $m['num'] }}
                        </td>

                        <td>
                            <div style="display: flex; flex-direction: column; gap: 3px;">
                                <span style="font-size: 12.5px; font-weight: 700; color: var(--ink);">{{ $m['date'] }}</span>
                                <span class="table-time-pill">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                        <circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />
                                    </svg>
                                    <span>{{ $m['time'] }}</span>
                                </span>
                            </div>
                        </td>

                        <td>
                            <div style="display: flex; flex-direction: column; gap: 2px;">
                                <span style="font-weight: 800; color: var(--ink); font-size: 13px;">{{ $m['sector_name'] }}</span>
                                @if(!empty($m['macroarea']))
                                    <span style="font-size: 11px; color: #64748b;" title="Etiqueta de texto libre">Ref: {{ $m['macroarea'] }}</span>
                                @endif
                            </div>
                        </td>

                        <td>
                            <div style="display: flex; flex-direction: column; gap: 2px;">
                                <span style="font-family: monospace; font-size: 11.5px; font-weight: 700; color: #0f172a;">
                                    {{ number_format($m['dimensions']['yi_largo'] ?? 0, 2) }}m × {{ number_format($m['dimensions']['xi_ancho'] ?? 0, 2) }}m
                                </span>
                                <span style="font-size: 12px; font-weight: 800; color: #0284c7;">
                                    A = {{ number_format($m['dimensions']['area_m2'] ?? 0, 2) }} m²
                                </span>
                            </div>
                        </td>

                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 4px;">
                                <span style="padding: 2px 7px; border-radius: 6px; background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; font-weight: 700; font-size: 11px;">
                                    P: {{ $m['counts_by_type']['peso'] ?? 0 }}
                                </span>
                                <span style="padding: 2px 7px; border-radius: 6px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-weight: 700; font-size: 11px;">
                                    Pr: {{ $m['counts_by_type']['produccion'] ?? 0 }}
                                </span>
                                <span style="padding: 2px 7px; border-radius: 6px; background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; font-weight: 700; font-size: 11px;">
                                    A: {{ $m['counts_by_type']['almacenamiento'] ?? 0 }}
                                </span>
                            </div>
                            <div style="font-size: 11px; color: #64748b;">
                                Σ E = {{ number_format($m['energia_total_mcal'] ?? 0, 1) }} Mcal · {{ count($m['fire_equipments'] ?? []) }} eq.
                            </div>
                        </td>

                        <td>
                            <div style="display: flex; flex-direction: column; gap: 2px;">
                                <span style="font-size: 11px; font-weight: 700; color: #475569;">
                                    Ra (máx): <strong style="color: #0f172a;">{{ $m['ra_value'] !== null ? number_format($m['ra_value'], 1) : 'Falta' }}</strong>
                                </span>
                                <span style="font-size: 13px; font-weight: 800; color: #0f172a;">
                                    {{ $m['calc']['Qp_Mcal_m2'] !== null ? number_format($m['qs_mcal_m2'], 2) . ' Mcal/m²' : '—' }}
                                </span>
                                <span style="font-size: 11px; color: #64748b;">
                                    {{ $m['calc']['Qp_MJ_m2'] !== null ? number_format($m['qs_mj_m2'], 1) . ' MJ/m²' : '' }}
                                </span>
                            </div>
                        </td>

                        <td>
                            <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-start;">
                                <span class="fire-risk-badge {{ $m['risk_theme'] }}" style="font-size: 11.5px; padding: 3px 9px;">
                                    @if($m['risk_nivel']) N{{ $m['risk_nivel'] }} · @endif {{ $m['risk_riesgo_upper'] }}
                                </span>
                                @if($hasErr)
                                    <span style="font-size: 10.5px; font-weight: 700; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 2px 6px; border-radius: 6px;">
                                        {{ count($m['errores']) }} error(es)
                                    </span>
                                @elseif($hasWarn)
                                    <span style="font-size: 10.5px; font-weight: 700; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; padding: 2px 6px; border-radius: 6px;">
                                        {{ count($m['avisos']) }} aviso(s)
                                    </span>
                                @endif
                            </div>
                        </td>

                        <td style="text-align: center;">
                            @if(!empty($m['images']))
                                <div class="table-thumb-preview" style="margin: 0 auto;"
                                    onclick="openPhotoGalleryFromIndex({{ $loop->index }})" title="Ver fotos">
                                    <img src="{{ $m['images'][0] }}" alt="Foto área">
                                    @if(count($m['images']) > 1)
                                        <span class="thumb-count-badge">+{{ count($m['images']) - 1 }}</span>
                                    @endif
                                </div>
                            @else
                                <span style="font-size: 11px; color: #94a3b8;">—</span>
                            @endif
                        </td>

                        <td>
                            <span style="font-size: 12px; font-weight: 600; color: #334155;">{{ $m['registered_by'] }}</span>
                        </td>

                        <td style="text-align: right;">
                            <div class="action-buttons-row" style="justify-content: flex-end;">
                                <button type="button" class="btn-icon-action" onclick="openMapModalByIndex({{ $loop->index }})" title="Ubicación">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn-icon-action" onclick="openEditMeasurementModal({{ $loop->index }})" title="Ver / Editar Área">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn-icon-action danger" onclick="confirmDeleteMeasurement({{ $loop->index }})" title="Eliminar Área">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 36px 20px; color: #64748b;">
                            No hay áreas registradas todavía. Haz clic en <strong>+ Nueva Área</strong> para iniciar el cálculo unificado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
