<div class="modal-backdrop-custom" id="createMeasurementModal" role="dialog" aria-modal="true" aria-labelledby="createMeasModalTitle">
    <div class="modal-dialog-illumination modal-dialog-lg" style="max-width: 1180px; width: 96%;">
        <div class="modal-header-custom">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 34px; height: 34px; border-radius: 9px; background: #fff7ed; color: #ea580c; display: grid; place-items: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 3.5z" />
                    </svg>
                </div>
                <div>
                    <h2 id="createMeasModalTitle" style="font-size: 17px; margin: 0; font-weight: 800; color: var(--ink);">
                        Nueva Área — Carga de Fuego Unificada
                    </h2>
                    <span style="font-size: 12px; color: #64748b; font-weight: 500;">
                        Combina ítems por Peso (Mcal/kg), Producción (Mcal/m²) y Almacenamiento (Mcal/m³) en una sola área.
                    </span>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeCreateMeasurementModal()" aria-label="Cerrar">✕</button>
        </div>

        <form action="{{ route('modules.fire_load.measurements.store', $module->id) }}" method="POST" enctype="multipart/form-data" id="createMeasurementForm">
            @csrf
            <input type="hidden" name="items" id="create_items_json" value="[]">
            <input type="hidden" name="fire_equipments" id="create_equipments_json" value="[]">

            <div class="modal-body-custom" style="max-height: 76vh; overflow-y: auto;">
                <div class="modal-three-cols-grid" style="grid-template-columns: 1fr 1.6fr 0.95fr;">

                    <!-- COL 1: Cabecera del Área -->
                    <div class="modal-col-card">
                        <div class="modal-col-heading">
                            <span>1. Datos del Área</span>
                        </div>

                        <div class="form-grid-two-cols">
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_point_number">Código <span class="req">*</span></label>
                                <input type="text" name="point_number" id="create_point_number" class="custom-form-input"
                                    required value="A-{{ str_pad($totalMeasurements + 1, 2, '0', STR_PAD_LEFT) }}">
                            </div>
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_measurement_date">Fecha <span class="req">*</span></label>
                                <input type="date" name="measurement_date" id="create_measurement_date" class="custom-form-input" required value="{{ date('Y-m-d') }}">
                            </div>
                        </div>

                        <div class="form-grid-two-cols">
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_measurement_time">Hora</label>
                                <input type="time" name="measurement_time" id="create_measurement_time" class="custom-form-input" value="{{ date('H:i') }}">
                            </div>
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_staff_id">Técnico Evaluador</label>
                                <select name="staff_id" id="create_staff_id" class="custom-form-select">
                                    @foreach($staffList as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="create_sector_name">Nombre del Área <span class="req">*</span></label>
                            <input type="text" name="sector_name" id="create_sector_name" class="custom-form-input" required placeholder="Ej: Depósito de obra civil">
                        </div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="create_macroarea">Macroárea (opcional, texto libre)</label>
                            <input type="text" name="macroarea" id="create_macroarea" class="custom-form-input" placeholder="Solo etiqueta informativa (sin cálculo)">
                        </div>

                        <div class="form-field-group" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 10px;">
                            <div style="font-size: 11px; font-weight: 800; color: #334155; text-transform: uppercase; margin-bottom: 6px; display: flex; justify-content: space-between;">
                                <span>Dimensiones del Área (m)</span>
                                <span id="create_calc_area_badge" style="color: #0284c7; background: #e0f2fe; padding: 1px 7px; border-radius: 6px;">0.00 m²</span>
                            </div>
                            <div class="form-grid-two-cols">
                                <div>
                                    <label class="form-field-label" for="create_yi_largo">Largo (m) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0" name="yi_largo" id="create_yi_largo" class="custom-form-input" required oninput="recalcAreaPreview('create')">
                                </div>
                                <div>
                                    <label class="form-field-label" for="create_xi_ancho">Ancho (m) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0" name="xi_ancho" id="create_xi_ancho" class="custom-form-input" required oninput="recalcAreaPreview('create')">
                                </div>
                            </div>
                            <input type="hidden" name="area_m2" id="create_area_m2" value="0">
                        </div>

                        <!-- Resumen en vivo CargaFuego -->
                        <div class="cf-summary-box" id="create_calc_preview_box">
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 800; color: #9a3412;">
                                <span>Qp = <span id="create_qp_mcal_disp">—</span> Mcal/m² (<span id="create_qp_mj_disp">—</span> MJ/m²)</span>
                                <span id="create_risk_badge_disp">Nivel —</span>
                            </div>
                            <div style="font-size: 11px; color: #7c2d12; margin-top: 4px;">
                                Ra área (máx ítems): <strong id="create_ra_disp">—</strong> · Energía: <strong id="create_energia_disp">0.00</strong> Mcal
                            </div>
                        </div>
                        <div id="create_errores_box"></div>
                        <div id="create_avisos_box"></div>
                    </div>

                    <!-- COL 2: Ítems del Área -->
                    <div class="modal-col-card">
                        <div class="modal-col-heading">
                            <span>2. Ítems Combustibles del Área</span>
                            <button type="button" class="btn-secondary-subtle" style="padding: 4px 10px; font-size: 11.5px;" onclick="addUnifiedItemRow('create')">
                                + Agregar Ítem
                            </button>
                        </div>
                        <div style="font-size: 11.5px; color: #64748b; margin-bottom: 10px;">
                            Elige el <strong>Tipo</strong> (Peso / Producción / Almacenamiento). La unidad y los campos requeridos se ajustan automáticamente.
                        </div>
                        <div id="create_items_container"></div>
                    </div>

                    <!-- COL 3: Equipos contra incendio, Fotos y Observaciones -->
                    <div class="modal-col-card">
                        <div class="modal-col-heading">
                            <span>3. Equipos, Fotos &amp; Notas</span>
                            <button type="button" class="btn-secondary-subtle" style="padding: 4px 9px; font-size: 11px;" onclick="addEquipmentRow('create')">+ Equipo</button>
                        </div>

                        <div id="create_equipments_container" style="margin-bottom: 12px;"></div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="create_photos">Fotografías del Área</label>
                            <input type="file" name="photos[]" id="create_photos" class="custom-form-input" multiple accept="image/*">
                        </div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="create_observations">Observaciones</label>
                            <textarea name="observations" id="create_observations" class="custom-form-input" rows="3" placeholder="Notas técnicas del área..."></textarea>
                        </div>

                        <div class="form-grid-two-cols">
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_latitude">Latitud</label>
                                <input type="number" step="any" name="latitude" id="create_latitude" class="custom-form-input">
                            </div>
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_longitude">Longitud</label>
                                <input type="number" step="any" name="longitude" id="create_longitude" class="custom-form-input">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer-custom">
                <button type="button" class="btn-secondary-subtle" onclick="closeCreateMeasurementModal()">Cancelar</button>
                <button type="submit" class="btn-primary-hero-action">Guardar Área</button>
            </div>
        </form>
    </div>
</div>
