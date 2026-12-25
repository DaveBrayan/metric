<div class="modal-backdrop-custom" id="editMeasurementModal" role="dialog" aria-modal="true" aria-labelledby="editMeasModalTitle">
    <div class="modal-dialog-illumination modal-dialog-lg" style="max-width: 1180px; width: 96%;">
        <div class="modal-header-custom">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 34px; height: 34px; border-radius: 9px; background: #fff7ed; color: #ea580c; display: grid; place-items: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 3.5z" />
                    </svg>
                </div>
                <div>
                    <h2 id="editMeasModalTitle" style="font-size: 17px; margin: 0; font-weight: 800; color: var(--ink);">
                        Editar Área — Carga de Fuego Unificada
                    </h2>
                    <span style="font-size: 12px; color: #64748b; font-weight: 500;">Actualización de superficie, ítems mixtos y cálculo NB 58005.</span>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeEditMeasurementModal()" aria-label="Cerrar">✕</button>
        </div>

        <form id="editMeasurementForm" action="" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="source_table" id="edit_source_table" value="fire_weight">
            <input type="hidden" name="items" id="edit_items_json" value="[]">
            <input type="hidden" name="fire_equipments" id="edit_equipments_json" value="[]">
            <input type="hidden" name="existing_images" id="edit_existing_images_json" value="[]">

            <div class="modal-body-custom" style="max-height: 76vh; overflow-y: auto;">
                <div class="modal-three-cols-grid" style="grid-template-columns: 1fr 1.6fr 0.95fr;">

                    <div class="modal-col-card">
                        <div class="modal-col-heading"><span>1. Datos del Área</span></div>

                        <div class="form-grid-two-cols">
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_point_number">Código <span class="req">*</span></label>
                                <input type="text" name="point_number" id="edit_point_number" class="custom-form-input" required>
                            </div>
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_measurement_date">Fecha <span class="req">*</span></label>
                                <input type="date" name="measurement_date" id="edit_measurement_date" class="custom-form-input" required>
                            </div>
                        </div>

                        <div class="form-grid-two-cols">
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_measurement_time">Hora</label>
                                <input type="time" name="measurement_time" id="edit_measurement_time" class="custom-form-input">
                            </div>
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_staff_id">Técnico Evaluador</label>
                                <select name="staff_id" id="edit_staff_id" class="custom-form-select">
                                    @foreach($staffList as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="edit_sector_name">Nombre del Área <span class="req">*</span></label>
                            <input type="text" name="sector_name" id="edit_sector_name" class="custom-form-input" required>
                        </div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="edit_macroarea">Macroárea (opcional, texto libre)</label>
                            <input type="text" name="macroarea" id="edit_macroarea" class="custom-form-input">
                        </div>

                        <div class="form-field-group" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 10px;">
                            <div style="font-size: 11px; font-weight: 800; color: #334155; text-transform: uppercase; margin-bottom: 6px; display: flex; justify-content: space-between;">
                                <span>Dimensiones del Área (m)</span>
                                <span id="edit_calc_area_badge" style="color: #0284c7; background: #e0f2fe; padding: 1px 7px; border-radius: 6px;">0.00 m²</span>
                            </div>
                            <div class="form-grid-two-cols">
                                <div>
                                    <label class="form-field-label" for="edit_yi_largo">Largo (m) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0" name="yi_largo" id="edit_yi_largo" class="custom-form-input" required oninput="recalcAreaPreview('edit')">
                                </div>
                                <div>
                                    <label class="form-field-label" for="edit_xi_ancho">Ancho (m) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0" name="xi_ancho" id="edit_xi_ancho" class="custom-form-input" required oninput="recalcAreaPreview('edit')">
                                </div>
                            </div>
                            <input type="hidden" name="area_m2" id="edit_area_m2" value="0">
                        </div>

                        <div class="cf-summary-box" id="edit_calc_preview_box">
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 800; color: #9a3412;">
                                <span>Qp = <span id="edit_qp_mcal_disp">—</span> Mcal/m² (<span id="edit_qp_mj_disp">—</span> MJ/m²)</span>
                                <span id="edit_risk_badge_disp">Nivel —</span>
                            </div>
                            <div style="font-size: 11px; color: #7c2d12; margin-top: 4px;">
                                Ra área (máx ítems): <strong id="edit_ra_disp">—</strong> · Energía: <strong id="edit_energia_disp">0.00</strong> Mcal
                            </div>
                        </div>
                        <div id="edit_errores_box"></div>
                        <div id="edit_avisos_box"></div>
                    </div>

                    <div class="modal-col-card">
                        <div class="modal-col-heading">
                            <span>2. Ítems Combustibles del Área</span>
                            <button type="button" class="btn-secondary-subtle" style="padding: 4px 10px; font-size: 11.5px;" onclick="addUnifiedItemRow('edit')">
                                + Agregar Ítem
                            </button>
                        </div>
                        <div id="edit_items_container"></div>
                    </div>

                    <div class="modal-col-card">
                        <div class="modal-col-heading">
                            <span>3. Equipos, Fotos &amp; Notas</span>
                            <button type="button" class="btn-secondary-subtle" style="padding: 4px 9px; font-size: 11px;" onclick="addEquipmentRow('edit')">+ Equipo</button>
                        </div>

                        <div id="edit_equipments_container" style="margin-bottom: 12px;"></div>
                        <div id="edit_existing_photos_preview" style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px;"></div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="edit_photos">Añadir Fotografías</label>
                            <input type="file" name="photos[]" id="edit_photos" class="custom-form-input" multiple accept="image/*">
                        </div>

                        <div class="form-field-group">
                            <label class="form-field-label" for="edit_observations">Observaciones</label>
                            <textarea name="observations" id="edit_observations" class="custom-form-input" rows="3"></textarea>
                        </div>

                        <div class="form-grid-two-cols">
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_latitude">Latitud</label>
                                <input type="number" step="any" name="latitude" id="edit_latitude" class="custom-form-input">
                            </div>
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_longitude">Longitud</label>
                                <input type="number" step="any" name="longitude" id="edit_longitude" class="custom-form-input">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer-custom">
                <button type="button" class="btn-secondary-subtle" onclick="closeEditMeasurementModal()">Cancelar</button>
                <button type="submit" class="btn-primary-hero-action">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>
