    <!-- 3. Tabla Maestra de Mediciones de Estrés por Frío (WCI / Sensación Térmica) -->
    <div class="cold-stress-table-card illumination-table-card">
        <!-- Toolbar (Buscador a la Derecha) -->
        <div class="cold-stress-toolbar illumination-toolbar" style="display: flex; justify-content: flex-end;">
            <div class="search-box-pill">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round" class="search-icon-inside">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="coldStressSearchInput" class="search-input-pill"
                    placeholder="Buscar por puesto, área, punto, personal o parámetros..."
                    onkeyup="searchColdStressLive()">
            </div>
        </div>

        <!-- Tabla Responsive -->
        <div class="table-responsive-box">
            <table class="modern-table" id="coldStressMasterTable">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">N°</th>
                        <th style="width: 120px;">Fecha / Hora</th>
                        <th style="width: 200px;">Área / Puesto</th>
                        <th style="width: 200px;">Metabolismo & Aislamiento</th>
                        <th style="width: 210px; text-align: center;">Parámetros Ambientales</th>
                        <th style="width: 160px; text-align: center;">IREQ &amp; Twc (ISO)</th>
                        <th style="width: 165px; text-align: center;">Evaluación / Dlim</th>
                        <th style="width: 85px; text-align: center;">Imágenes</th>
                        <th style="width: 140px;">Registrado por</th>
                        <th style="width: 90px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="coldStressTableBody">
                    @forelse($measurements as $idx => $m)
                        @php
                            $isCompliant = $m['is_compliant'] ?? true;
                            $riesgo = $m['nivel_riesgo'] ?? 'Bajo';
                            $rawNum = (string)($m['num'] ?? $m['point_number'] ?? ($idx + 1));
                            $cleanNum = intval(preg_replace('/[^0-9]/', '', $rawNum)) ?: ($idx + 1);
                            $searchBlob = strtolower(($cleanNum) . ' ' . ($m['area'] ?? '') . ' ' . ($m['puesto_trabajo'] ?? '') . ' ' . ($m['desc_actividades'] ?? '') . ' ' . ($m['metabolismo'] ?? '') . ' ' . ($m['aislamiento'] ?? '') . ' ' . ($m['staff_name'] ?? '') . ' ' . ($m['location_description'] ?? ''));
                            $firstPhoto = !empty($m['photos']) && is_array($m['photos']) ? $m['photos'][0] : ($m['image_path'] ?? null);
                            $photoCount = !empty($m['photos']) && is_array($m['photos']) ? count($m['photos']) : ($firstPhoto ? 1 : 0);
                        @endphp
                        <tr class="cold-stress-data-row"
                            data-compliant="{{ $isCompliant ? 'compliant' : 'non-compliant' }}"
                            data-risk="{{ $riesgo }}"
                            data-search="{{ $searchBlob }}">

                            <!-- 1. N° -->
                            <td style="font-family: 'Outfit', sans-serif; font-weight: 800; color: #94a3b8; font-size: 13.5px; text-align: center;">
                                {{ sprintf('%02d', $cleanNum) }}
                            </td>

                            <!-- 2. Fecha / Hora -->
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 3px;">
                                    <span style="font-size: 12.5px; font-weight: 700; color: var(--ink);">{{ $m['date_formatted'] }}</span>
                                    <span class="table-time-pill" title="Hora de medición">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10" />
                                            <polyline points="12 6 12 12 16 14" />
                                        </svg>
                                        <span>{{ $m['time_raw'] ?: '—' }}</span>
                                    </span>
                                </div>
                            </td>

                            <!-- 3. Área / Puesto de Trabajo -->
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <span style="font-weight: 700; color: var(--ink); font-size: 13.5px;" title="{{ $m['puesto_trabajo'] }}">
                                        {{ $m['puesto_trabajo'] ?: 'Puesto no especificado' }}
                                    </span>
                                    <span style="font-size: 11.5px; color: #64748b; font-weight: 600;" title="Área: {{ $m['area'] }}">
                                        {{ $m['area'] ?: 'Área Operativa' }}
                                    </span>
                                </div>
                            </td>

                            <!-- 4. Metabolismo & Aislamiento -->
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <span class="activity-name-tag" title="{{ $m['metabolismo'] }}">
                                        {{ $m['metabolismo'] }}
                                    </span>
                                    <span style="font-size: 11px; color: #64748b; font-weight: 600;" title="Aislamiento: {{ $m['aislamiento'] }}">
                                        {{ $m['aislamiento'] }}
                                    </span>
                                </div>
                            </td>

                            <!-- 5. Parámetros Ambientales (T. Aire, V. Viento, %HR, Presión) -->
                            <td style="text-align: center;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 3px;"
                                     title="Lecturas: Temp Aire: {{ $m['temp_c'] }}°C | Viento: {{ $m['vel_viento_ms'] }} m/s | %HR: {{ $m['hr_percent'] }}% | Presión: {{ $m['presion_mmhg'] }} mmHg">
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: wrap;">
                                        <span style="font-size: 12.5px; font-weight: 800; font-family: 'JetBrains Mono', monospace; color: #0284c7;">
                                            {{ $m['temp_c'] !== null ? number_format($m['temp_c'], 1) . '°C' : '—' }}
                                        </span>
                                        <span class="lux-req-code" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $m['vel_viento_ms'] !== null ? number_format($m['vel_viento_ms'], 2) . ' m/s' : '0.20 m/s' }}
                                        </span>
                                    </div>
                                    <div style="font-size: 11px; font-family: 'JetBrains Mono', monospace; color: #64748b;">
                                        <span>HR: {{ $m['hr_percent'] !== null ? number_format($m['hr_percent'], 0) . '%' : '—' }}</span>
                                        @if($m['presion_mmhg'])
                                            <span style="color: #94a3b8;"> • </span>
                                            <span>P: {{ number_format($m['presion_mmhg'], 0) }} mmHg</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- 6. IREQ & Twc (NB/ISO 11079) -->
                            <td style="text-align: center;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 3px;">
                                    <span style="font-family: 'JetBrains Mono', monospace; font-weight: 800; font-size: 12.5px; color: #0284c7;"
                                        title="Enfriamiento por viento (Twc): {{ $m['sensacion_termica_c'] }} °C">
                                        Twc: {{ $m['sensacion_termica_c'] !== null ? number_format($m['sensacion_termica_c'], 1) . ' °C' : '—' }}
                                    </span>
                                    <span class="lux-req-code" style="font-size: 10.5px; padding: 2px 7px;"
                                        title="IREQ Mín / Neutro vs Ropa resultante">
                                        IREQ: {{ $m['ireq_min_clo'] !== null ? number_format($m['ireq_min_clo'], 1) : '—' }} / {{ $m['ireq_neu_clo'] !== null ? number_format($m['ireq_neu_clo'], 1) : '—' }} clo
                                    </span>
                                </div>
                            </td>

                            <!-- 7. Evaluación ISO 11079 & Dlim -->
                            <td style="text-align: center;">
                                @php
                                    $noAplica = $m['temp_c'] !== null && (float) $m['temp_c'] > 10.0;
                                    $riesgoLower = strtolower($riesgo);
                                @endphp
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 3px;">
                                    @if($noAplica)
                                        <span class="lux-measured-badge warning" style="font-size: 10.5px; padding: 3px 8px; background: #f1f5f9; color: #475569; border-color: #cbd5e1;">
                                            <span>No aplica (ta &gt; 10 °C)</span>
                                        </span>
                                    @elseif(str_contains($riesgoLower, 'adecuada'))
                                        <span class="lux-measured-badge compliant" style="font-size: 11px; padding: 3px 9px;">
                                            <span>Ropa adecuada</span>
                                        </span>
                                    @elseif(str_contains($riesgoLower, 'más que suficiente') || str_contains($riesgoLower, 'mas que suficiente'))
                                        <span class="lux-measured-badge warning" style="font-size: 10.5px; padding: 3px 8px;">
                                            <span>Más que suficiente</span>
                                        </span>
                                    @elseif(str_contains($riesgoLower, 'insuficiente') || !$isCompliant)
                                        <span class="lux-measured-badge non-compliant" style="font-size: 11px; padding: 3px 9px;">
                                            <span>{{ $riesgo }}</span>
                                        </span>
                                    @else
                                        <span class="lux-measured-badge compliant" style="font-size: 11px; padding: 3px 9px;">
                                            <span>{{ $riesgo }}</span>
                                        </span>
                                    @endif
                                    <span style="font-size: 10.5px; font-weight: 600; color: #64748b; max-width: 155px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                                        title="{{ $m['tiempo_limite_exposicion'] }}">
                                        Dlim: {{ $m['tiempo_limite_exposicion'] }}
                                    </span>
                                </div>
                            </td>

                            <!-- 8. Imágenes / Fotos (Thumbnail idéntico a iluminación y calor) -->
                            <td style="text-align: center;">
                                @if($firstPhoto)
                                    <div class="table-thumb-preview"
                                        onclick='openPhotoViewer(@json($m["photos"] ?? [$firstPhoto]), "Punto {{ $cleanNum }}: {{ addslashes($m["puesto_trabajo"]) }}")'
                                        title="Ver fotografía ampliada">
                                        <img src="{{ $firstPhoto }}" alt="Foto">
                                        @if($photoCount > 1)
                                            <span class="table-thumb-count-badge">{{ $photoCount }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="table-thumb-preview" style="cursor: default; opacity: 0.5;" title="Sin fotografía registrada">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                                            <circle cx="9" cy="9" r="2" />
                                            <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                                        </svg>
                                    </div>
                                @endif
                            </td>

                            <!-- 9. Registrado por (Badge idéntico a iluminación) -->
                            <td>
                                <span class="badge-registered-staff" title="Registrado por: {{ $m['staff_name'] }}">
                                    {{ $m['staff_name'] }}
                                </span>
                            </td>

                            <!-- 10. Acciones -->
                            <td style="text-align: right;">
                                <div class="admin-actions-cell" style="justify-content: flex-end; gap: 8px;">
                                    <button type="button" class="btn-admin-icon-action theme-cyan"
                                        onclick='openViewMeasurementModal(@json($m))'
                                        title="Ver detalle del punto"
                                        aria-label="Ver">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                    <button type="button" class="btn-admin-icon-action theme-danger"
                                        onclick="confirmDeleteMeasurement({{ $m['id'] }}, '{{ addslashes($m['puesto_trabajo']) }}')"
                                        title="Eliminar medición"
                                        aria-label="Eliminar">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6" />
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="emptyTableRow">
                            <td colspan="10">
                                <div class="table-empty-state">
                                    <div class="empty-icon-wrap" style="color: #0284c7; background: #f0f9ff;">
                                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0z" />
                                            <line x1="2" y1="12" x2="6" y2="12" />
                                            <line x1="18" y1="12" x2="22" y2="12" />
                                        </svg>
                                    </div>
                                    <h3>No hay mediciones de estrés por frío registradas</h3>
                                    <p>Haz clic en "+ Nuevo Punto de Medición" para registrar la primera evaluación de estrés por frío e índice WCI.</p>
                                    <button type="button" class="btn-primary-hero-action" onclick="openCreateMeasurementModal()">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                            <line x1="12" y1="5" x2="12" y2="19" />
                                            <line x1="5" y1="12" x2="19" y2="12" />
                                        </svg>
                                        <span>Registrar Primera Medición</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noResultsSearchRow" style="display: none;">
                        <td colspan="10" style="text-align: center; color: #64748b; padding: 36px; font-weight: 500;">
                            No se encontraron puntos de medición que coincidan con la búsqueda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Barra de Paginación Reactiva (Idéntica a Iluminación y Calor) -->
        <div class="illumination-pagination-container cold-stress-pagination-container" id="coldStressPaginationBar">
            <div class="illumination-pagination-info cold-stress-pagination-info" id="coldStressPaginationInfo">
                Mostrando <strong id="coldStressPageStart">1</strong> a <strong id="coldStressPageEnd">{{ min(10, count($measurements)) }}</strong> de <strong
                    id="coldStressPageTotal">{{ $totalMeasurements }}</strong> puntos de medición
            </div>
            <div class="illumination-pagination-controls cold-stress-pagination-controls" id="coldStressPaginationControls">
                <!-- Generado reactivamente por JS -->
            </div>
        </div>
    </div>
