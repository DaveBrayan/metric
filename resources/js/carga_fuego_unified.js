/**
 * Carga de Fuego Unificada por Área — METRIC v2
 * Reutiliza CargaFuego.calcularCargaFuego() de public/js/carga_fuego.js
 */
(function () {
    'use strict';

    var cfg = window.METRIC_FIRE_LOAD_CONFIG || {};
    var measurements = Array.isArray(cfg.measurements) ? cfg.measurements : [];
    var presets = cfg.presetCatalogs || { peso: [], produccion: [], almacenamiento: [] };
    var modalState = {
        create: { items: [], equipments: [] },
        edit: { items: [], equipments: [], existingImages: [] }
    };

    var EQUIPMENT_TYPES = ['EXTINTOR', 'PULSADOR', 'ALARMA', 'HIDRANTE', 'BOCA DE INCENDIO', 'DETECTORES'];

    var TIPO_META = {
        peso: { label: 'Peso', unit: 'Mcal/kg' },
        produccion: { label: 'Producción', unit: 'Mcal/m²' },
        almacenamiento: { label: 'Almacenamiento', unit: 'Mcal/m³' }
    };

    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function openModal(id) {
        var el = document.getElementById(id);
        if (el) { el.style.display = 'flex'; el.classList.add('open'); }
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) { el.style.display = 'none'; el.classList.remove('open'); }
    }

    function buildPresetOptionsHtml(tipo) {
        var list = presets[tipo] || [];
        var html = '<option value="">— Seleccionar referencia (opcional) —</option>';
        list.forEach(function (p, idx) {
            html += '<option value="' + idx + '">' + escapeHtml(p.referencia) + ' (' + p.valor + ')</option>';
        });
        return html;
    }

    function defaultItem(tipo) {
        return {
            tipo: tipo || 'peso',
            descripcion: '',
            referencia: '',
            cantidad: 1,
            peso_kg: null,
            largo: null,
            ancho: null,
            alto: null,
            valor: null,
            Ci: 1.0,
            Ra: 1.0,
            observacion: ''
        };
    }

    window.renderItemsList = function (mode) {
        var container = document.getElementById(mode + '_items_container');
        if (!container) return;
        var items = modalState[mode].items;
        if (!items.length) {
            container.innerHTML = '<div style="padding:16px;text-align:center;color:#64748b;border:1.5px dashed #cbd5e1;border-radius:10px;font-size:12px;">Sin ítems. Presiona <strong>+ Agregar Ítem</strong>.</div>';
            recalcAreaPreview(mode);
            return;
        }

        var html = '';
        items.forEach(function (it, idx) {
            var tipo = it.tipo || 'peso';
            var meta = TIPO_META[tipo] || TIPO_META.peso;

            var fieldsHtml = '';
            // Cantidad común a los 3 tipos
            fieldsHtml += '<div><label class="form-field-label">Cantidad *</label>' +
                '<input type="number" step="0.01" min="0" class="custom-form-input" value="' + escapeHtml(it.cantidad ?? '') + '" ' +
                'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'cantidad\',this.value)"></div>';

            if (tipo === 'peso') {
                fieldsHtml += '<div><label class="form-field-label">Peso (kg) *</label>' +
                    '<input type="number" step="0.01" min="0" class="custom-form-input" value="' + escapeHtml(it.peso_kg ?? '') + '" ' +
                    'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'peso_kg\',this.value)"></div>';
            } else {
                fieldsHtml += '<div><label class="form-field-label">Largo (m) *</label>' +
                    '<input type="number" step="0.01" min="0" class="custom-form-input" value="' + escapeHtml(it.largo ?? '') + '" ' +
                    'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'largo\',this.value)"></div>';
                fieldsHtml += '<div><label class="form-field-label">Ancho (m) *</label>' +
                    '<input type="number" step="0.01" min="0" class="custom-form-input" value="' + escapeHtml(it.ancho ?? '') + '" ' +
                    'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'ancho\',this.value)"></div>';
                if (tipo === 'almacenamiento') {
                    fieldsHtml += '<div><label class="form-field-label">Alto (m) *</label>' +
                        '<input type="number" step="0.01" min="0" class="custom-form-input" value="' + escapeHtml(it.alto ?? '') + '" ' +
                        'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'alto\',this.value)"></div>';
                }
            }

            fieldsHtml += '<div><label class="form-field-label">Valor (' + meta.unit + ') *</label>' +
                '<input type="number" step="0.01" min="0" class="custom-form-input" value="' + escapeHtml(it.valor ?? '') + '" ' +
                'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'valor\',this.value)"></div>';

            var ciVal = it.Ci != null ? Number(it.Ci) : '';
            var raVal = it.Ra != null ? Number(it.Ra) : '';

            html += '<div class="cf-item-card" id="' + mode + '_item_card_' + idx + '">' +
                '<div class="cf-item-head">' +
                    '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">' +
                        '<strong style="font-size:12px;color:#0f172a;">Ítem #' + (idx + 1) + '</strong>' +
                        '<select class="custom-form-select" style="width:auto;padding:4px 10px;font-size:12px;" onchange="changeUnifiedItemType(\'' + mode + '\',' + idx + ',this.value)">' +
                            '<option value="peso"' + (tipo === 'peso' ? ' selected' : '') + '>Peso (Mcal/kg)</option>' +
                            '<option value="produccion"' + (tipo === 'produccion' ? ' selected' : '') + '>Producción (Mcal/m²)</option>' +
                            '<option value="almacenamiento"' + (tipo === 'almacenamiento' ? ' selected' : '') + '>Almacenamiento (Mcal/m³)</option>' +
                        '</select>' +
                        '<span class="cf-unit-pill">Unidad fija: ' + meta.unit + '</span>' +
                    '</div>' +
                    '<button type="button" class="btn-icon-action danger" onclick="removeUnifiedItemRow(\'' + mode + '\',' + idx + ')" title="Quitar ítem">✕</button>' +
                '</div>' +
                '<div class="form-grid-two-cols" style="margin-bottom:8px;">' +
                    '<div><label class="form-field-label">Material / Descripción</label>' +
                    '<input type="text" class="custom-form-input" placeholder="Ej: Pallets madera" value="' + escapeHtml(it.descripcion || '') + '" ' +
                    'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'descripcion\',this.value)"></div>' +
                    '<div><label class="form-field-label">Referencia de tabla (auto-relleno)</label>' +
                    '<select class="custom-form-select" onchange="applyPresetToItem(\'' + mode + '\',' + idx + ',this.value)">' +
                        buildPresetOptionsHtml(tipo) +
                    '</select></div>' +
                '</div>' +
                '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(105px,1fr));gap:8px;margin-bottom:8px;">' +
                    fieldsHtml +
                '</div>' +
                '<div class="form-grid-two-cols">' +
                    '<div><label class="form-field-label">Ci (Peligrosidad)</label>' +
                    '<select class="custom-form-select" onchange="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'Ci\',this.value)">' +
                        '<option value=""' + (ciVal === '' ? ' selected' : '') + '>Sin especificar (1.0)</option>' +
                        '<option value="1"' + (ciVal === 1 ? ' selected' : '') + '>1.0 — Bajo</option>' +
                        '<option value="1.3"' + (ciVal === 1.3 ? ' selected' : '') + '>1.3 — Medio</option>' +
                        '<option value="1.6"' + (ciVal === 1.6 ? ' selected' : '') + '>1.6 — Alto</option>' +
                        ((ciVal !== '' && [1, 1.3, 1.6].indexOf(ciVal) < 0) ? '<option value="' + ciVal + '" selected>' + ciVal + ' (Histórico fuera de tabla)</option>' : '') +
                    '</select></div>' +
                    '<div><label class="form-field-label">Ra ítem (Riesgo activación)</label>' +
                    '<select class="custom-form-select" onchange="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'Ra\',this.value)">' +
                        '<option value=""' + (raVal === '' ? ' selected' : '') + '>Sin Ra</option>' +
                        '<option value="1"' + (raVal === 1 ? ' selected' : '') + '>1.0 — Bajo</option>' +
                        '<option value="1.5"' + (raVal === 1.5 ? ' selected' : '') + '>1.5 — Medio</option>' +
                        '<option value="3"' + (raVal === 3 ? ' selected' : '') + '>3.0 — Alto</option>' +
                        ((raVal !== '' && [1, 1.5, 3].indexOf(raVal) < 0) ? '<option value="' + raVal + '" selected>' + raVal + ' (Fuera de tabla)</option>' : '') +
                    '</select></div>' +
                '</div>' +
                '<div style="margin-top:6px;"><input type="text" class="custom-form-input" placeholder="Observación del ítem (opcional)" value="' + escapeHtml(it.observacion || '') + '" ' +
                'oninput="updateUnifiedItemField(\'' + mode + '\',' + idx + ',\'observacion\',this.value)"></div>' +
            '</div>';
        });

        container.innerHTML = html;
        recalcAreaPreview(mode);
    };

    window.addUnifiedItemRow = function (mode, tipo) {
        modalState[mode].items.push(defaultItem(tipo || 'peso'));
        renderItemsList(mode);
    };

    window.removeUnifiedItemRow = function (mode, idx) {
        modalState[mode].items.splice(idx, 1);
        renderItemsList(mode);
    };

    window.changeUnifiedItemType = function (mode, idx, newType) {
        var it = modalState[mode].items[idx];
        if (!it) return;
        it.tipo = newType;
        if (newType === 'peso') {
            it.largo = null; it.ancho = null; it.alto = null;
        } else if (newType === 'produccion') {
            it.peso_kg = null; it.alto = null;
        } else {
            it.peso_kg = null;
        }
        renderItemsList(mode);
    };

    window.applyPresetToItem = function (mode, idx, presetIdxRaw) {
        if (presetIdxRaw === '') return;
        var it = modalState[mode].items[idx];
        var list = presets[it.tipo || 'peso'] || [];
        var p = list[Number(presetIdxRaw)];
        if (!p) return;
        it.referencia = p.referencia;
        if (!it.descripcion) it.descripcion = p.referencia;
        it.valor = p.valor;
        it.Ci = p.ci;
        it.Ra = p.ra;
        renderItemsList(mode);
    };

    window.updateUnifiedItemField = function (mode, idx, field, rawVal) {
        var it = modalState[mode].items[idx];
        if (!it) return;
        if (['cantidad', 'peso_kg', 'largo', 'ancho', 'alto', 'valor', 'Ci', 'Ra'].indexOf(field) >= 0) {
            it[field] = rawVal === '' ? null : Number(rawVal);
        } else {
            it[field] = rawVal;
        }
        recalcAreaPreview(mode);
    };

    window.recalcAreaPreview = function (mode) {
        var largoEl = document.getElementById(mode + '_yi_largo');
        var anchoEl = document.getElementById(mode + '_xi_ancho');
        var areaEl = document.getElementById(mode + '_area_m2');
        var areaBadge = document.getElementById(mode + '_calc_area_badge');

        var largo = parseFloat(largoEl ? largoEl.value : 0) || 0;
        var ancho = parseFloat(anchoEl ? anchoEl.value : 0) || 0;
        var sup = largo * ancho;
        if (areaEl) areaEl.value = sup.toFixed(2);
        if (areaBadge) areaBadge.textContent = sup.toFixed(2) + ' m²';

        var itemsJsonEl = document.getElementById(mode + '_items_json');
        if (itemsJsonEl) itemsJsonEl.value = JSON.stringify(modalState[mode].items);

        var eqJsonEl = document.getElementById(mode + '_equipments_json');
        if (eqJsonEl) eqJsonEl.value = JSON.stringify(modalState[mode].equipments);

        if (!window.CargaFuego) return;
        var res = window.CargaFuego.calcularCargaFuego({
            codigo: (document.getElementById(mode + '_point_number') || {}).value,
            nombre: (document.getElementById(mode + '_sector_name') || {}).value,
            largo: largo,
            ancho: ancho,
            superficie_m2: sup,
            items: modalState[mode].items
        });

        var qpMcalEl = document.getElementById(mode + '_qp_mcal_disp');
        var qpMjEl = document.getElementById(mode + '_qp_mj_disp');
        var riskEl = document.getElementById(mode + '_risk_badge_disp');
        var raEl = document.getElementById(mode + '_ra_disp');
        var eEl = document.getElementById(mode + '_energia_disp');

        if (qpMcalEl) qpMcalEl.textContent = res.Qp_Mcal_m2 !== null ? res.Qp_Mcal_m2.toFixed(2) : '—';
        if (qpMjEl) qpMjEl.textContent = res.Qp_MJ_m2 !== null ? res.Qp_MJ_m2.toFixed(1) : '—';
        if (riskEl) riskEl.textContent = res.nivel ? ('Nivel ' + res.nivel + ' · ' + res.riesgo) : 'Sin evaluar';
        if (raEl) raEl.textContent = res.Ra !== null ? res.Ra.toFixed(1) : 'Falta';
        if (eEl) eEl.textContent = (res.energia_Mcal.total || 0).toFixed(2);

        var errBox = document.getElementById(mode + '_errores_box');
        if (errBox) {
            errBox.innerHTML = res.errores.length
                ? '<div class="cf-alert-box cf-alert-red"><strong>Errores (suman 0 Mcal):</strong><br>' + res.errores.map(escapeHtml).join('<br>') + '</div>'
                : '';
        }

        var warnBox = document.getElementById(mode + '_avisos_box');
        if (warnBox) {
            warnBox.innerHTML = res.avisos.length
                ? '<div class="cf-alert-box cf-alert-amber"><strong>Avisos:</strong><br>' + res.avisos.map(escapeHtml).join('<br>') + '</div>'
                : '';
        }
    };

    // ==================== EQUIPOS CONTRA INCENDIO ====================
    window.renderEquipmentsList = function (mode) {
        var c = document.getElementById(mode + '_equipments_container');
        if (!c) return;
        var list = modalState[mode].equipments;
        if (!list.length) {
            c.innerHTML = '<div style="font-size:11.5px;color:#64748b;">Sin equipos registrados.</div>';
            recalcAreaPreview(mode);
            return;
        }
        var html = '';
        list.forEach(function (eq, idx) {
            var opts = EQUIPMENT_TYPES.map(function (t) {
                return '<option value="' + t + '"' + (eq.tipo === t ? ' selected' : '') + '>' + t + '</option>';
            }).join('');
            html += '<div style="display:grid;grid-template-columns:1.2fr 65px auto;gap:6px;margin-bottom:6px;align-items:center;">' +
                '<select class="custom-form-select" onchange="updateEqField(\'' + mode + '\',' + idx + ',\'tipo\',this.value)">' + opts + '</select>' +
                '<input type="number" min="1" class="custom-form-input" value="' + escapeHtml(eq.cantidad || 1) + '" onchange="updateEqField(\'' + mode + '\',' + idx + ',\'cantidad\',this.value)">' +
                '<button type="button" class="btn-icon-action danger" onclick="removeEqRow(\'' + mode + '\',' + idx + ')">✕</button>' +
            '</div>' +
            '<input type="text" class="custom-form-input" style="margin-bottom:8px;font-size:11.5px;" placeholder="Observación equipo..." value="' + escapeHtml(eq.observacion || '') + '" oninput="updateEqField(\'' + mode + '\',' + idx + ',\'observacion\',this.value)">';
        });
        c.innerHTML = html;
        recalcAreaPreview(mode);
    };

    window.addEquipmentRow = function (mode) {
        modalState[mode].equipments.push({ tipo: 'EXTINTOR', cantidad: 1, observacion: '' });
        renderEquipmentsList(mode);
    };

    window.removeEqRow = function (mode, idx) {
        modalState[mode].equipments.splice(idx, 1);
        renderEquipmentsList(mode);
    };

    window.updateEqField = function (mode, idx, field, val) {
        var eq = modalState[mode].equipments[idx];
        if (!eq) return;
        eq[field] = field === 'cantidad' ? (parseInt(val, 10) || 1) : val;
        recalcAreaPreview(mode);
    };

    // ==================== MODALES CRUD ====================
    window.openCreateMeasurementModal = function () {
        modalState.create.items = [defaultItem('peso')];
        modalState.create.equipments = [];
        renderItemsList('create');
        renderEquipmentsList('create');
        openModal('createMeasurementModal');
    };

    window.closeCreateMeasurementModal = function () { closeModal('createMeasurementModal'); };

    window.openEditMeasurementModal = function (index) {
        var m = measurements[index];
        if (!m) return;
        var form = document.getElementById('editMeasurementForm');
        form.action = cfg.baseUpdateUrlTemplate.replace('__ID__', m.id);
        document.getElementById('edit_source_table').value = m.source_table || 'fire_weight';
        document.getElementById('edit_point_number').value = m.point_number || '';
        document.getElementById('edit_measurement_date').value = m.raw_date || '';
        document.getElementById('edit_measurement_time').value = m.time || '';
        document.getElementById('edit_staff_id').value = m.staff_id || '';
        document.getElementById('edit_sector_name').value = m.sector_name || '';
        document.getElementById('edit_macroarea').value = m.macroarea || '';
        document.getElementById('edit_yi_largo').value = (m.dimensions && m.dimensions.yi_largo) || 0;
        document.getElementById('edit_xi_ancho').value = (m.dimensions && m.dimensions.xi_ancho) || 0;
        document.getElementById('edit_observations').value = m.observations || '';
        document.getElementById('edit_latitude').value = m.latitude != null ? m.latitude : '';
        document.getElementById('edit_longitude').value = m.longitude != null ? m.longitude : '';

        modalState.edit.items = JSON.parse(JSON.stringify(m.items || []));
        modalState.edit.equipments = JSON.parse(JSON.stringify(m.fire_equipments || []));
        modalState.edit.existingImages = JSON.parse(JSON.stringify(m.images || []));
        document.getElementById('edit_existing_images_json').value = JSON.stringify(modalState.edit.existingImages);
        renderExistingPhotos('edit');
        renderItemsList('edit');
        renderEquipmentsList('edit');
        openModal('editMeasurementModal');
    };

    function renderExistingPhotos(mode) {
        var c = document.getElementById(mode + '_existing_photos_preview');
        if (!c) return;
        c.innerHTML = modalState[mode].existingImages.map(function (url, idx) {
            return '<div style="position:relative;width:54px;height:54px;border-radius:8px;overflow:hidden;border:1px solid #cbd5e1;">' +
                '<img src="' + escapeHtml(url) + '" style="width:100%;height:100%;object-fit:cover;">' +
                '<button type="button" onclick="removeExistingPhoto(' + idx + ')" style="position:absolute;top:1px;right:1px;background:#ef4444;color:#fff;border:none;border-radius:50%;width:16px;height:16px;font-size:10px;cursor:pointer;">✕</button>' +
            '</div>';
        }).join('');
    }

    window.removeExistingPhoto = function (idx) {
        modalState.edit.existingImages.splice(idx, 1);
        document.getElementById('edit_existing_images_json').value = JSON.stringify(modalState.edit.existingImages);
        renderExistingPhotos('edit');
    };

    window.closeEditMeasurementModal = function () { closeModal('editMeasurementModal'); };

    window.confirmDeleteMeasurement = function (index) {
        var m = measurements[index];
        if (!m) return;
        if (!confirm('¿Enviar el área "' + m.sector_name + '" a la Papelera de Reciclaje?')) return;
        var f = document.getElementById('deleteMeasurementForm');
        f.action = cfg.baseDeleteUrlTemplate.replace('__ID__', m.id);
        document.getElementById('delete_source_table').value = m.source_table || 'fire_weight';
        f.submit();
    };

    window.searchFireLoadLive = function () {
        var q = (document.getElementById('fireSearchInput').value || '').toLowerCase().trim();
        document.querySelectorAll('.fire-data-row').forEach(function (tr) {
            var kw = tr.getAttribute('data-search') || '';
            tr.style.display = (!q || kw.indexOf(q) >= 0) ? '' : 'none';
        });
    };

    // ==================== HEADER AUTO-SAVE ====================
    window.autoSaveHeaderField = function () {
        fetch(cfg.updateHeaderUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({
                installation_name: (document.getElementById('inline_installation_name') || {}).value,
                start_date: (document.getElementById('inline_start_date') || {}).value,
                end_date: (document.getElementById('inline_end_date') || {}).value,
                monitoring_type: (document.getElementById('inline_monitoring_type') || {}).value
            })
        }).catch(function () {});
    };

    // ==================== TABLAS Y EXPORTACIÓN EXCEL (2 HOJAS, SIN FÓRMULAS) ====================
    window.openFireTablesModal = function () { openModal('fireTablesModal'); };
    window.closeFireTablesModal = function () { closeModal('fireTablesModal'); };
    window.openExportModal = function () { openModal('exportOptionsModal'); };
    window.closeExportModal = function () { closeModal('exportOptionsModal'); };
    window.closePhotoReportModal = function () { closeModal('photoReportModal'); };

    window.downloadUnifiedFireLoadExcel = async function () {
        if (!window.ExcelJS) { alert('ExcelJS no está disponible.'); return; }
        var wb = new ExcelJS.Workbook();
        var wsDatos = wb.addWorksheet('Datos');
        var wsRes = wb.addWorksheet('Resultados');

        wsDatos.addRow([
            'Código', 'Área', 'Macroárea (texto)', 'Superficie (m²)', 'Ra Área', 'Tipo',
            'Material / Descripción', 'Cantidad', 'Peso (kg)', 'Largo (m)', 'Ancho (m)', 'Alto (m)',
            'Referencia de tabla', 'Valor', 'Unidad', 'Ci', 'Ra Ítem', 'Energía (Mcal)', 'Observación', 'Fotos'
        ]);
        wsDatos.getRow(1).font = { bold: true };

        wsRes.addRow([
            'Código', 'Área', 'Macroárea (texto)', 'Superficie (m²)', 'Ra Área',
            'Energía total (Mcal)', 'Qp (Mcal/m²)', 'Qp (MJ/m²)', 'Nivel', 'Riesgo', 'Ítems con error', 'Equipamiento'
        ]);
        wsRes.getRow(1).font = { bold: true };

        measurements.forEach(function (m) {
            var calc = m.calc || {};
            var fotosStr = (m.images || []).join(' | ');
            var items = m.items || [];
            if (!items.length) {
                wsDatos.addRow([
                    m.num, m.sector_name, m.macroarea || '', m.dimensions ? m.dimensions.area_m2 : 0,
                    calc.Ra != null ? calc.Ra : '', '', 'Sin ítems registrados', '', '', '', '', '', '', '', '', '', '', 0,
                    m.observations || '', fotosStr
                ]);
            } else {
                items.forEach(function (it, idx) {
                    var det = (calc.detalle && calc.detalle[idx]) ? calc.detalle[idx] : {};
                    wsDatos.addRow([
                        m.num,
                        m.sector_name,
                        m.macroarea || '',
                        m.dimensions ? m.dimensions.area_m2 : 0,
                        calc.Ra != null ? calc.Ra : '',
                        it.tipo || '',
                        it.descripcion || '',
                        it.cantidad != null ? it.cantidad : '',
                        it.peso_kg != null ? it.peso_kg : '',
                        it.largo != null ? it.largo : '',
                        it.ancho != null ? it.ancho : '',
                        it.alto != null ? it.alto : '',
                        it.referencia || '',
                        it.valor != null ? it.valor : '',
                        det.unidad || (TIPO_META[it.tipo] ? TIPO_META[it.tipo].unit : ''),
                        it.Ci != null ? it.Ci : 1.0,
                        it.Ra != null ? it.Ra : '',
                        det.Mcal != null ? Number(Number(det.Mcal).toFixed(2)) : 0,
                        it.observacion || '',
                        idx === 0 ? fotosStr : ''
                    ]);
                });
            }

            var eqResumen = (m.fire_equipments || []).map(function (e) {
                return (e.cantidad || 1) + 'x ' + (e.tipo || 'Equipo');
            }).join(', ');

            wsRes.addRow([
                m.num,
                m.sector_name,
                m.macroarea || '',
                m.dimensions ? m.dimensions.area_m2 : 0,
                calc.Ra != null ? calc.Ra : 'Falta',
                Number((m.energia_total_mcal || 0).toFixed(2)),
                calc.Qp_Mcal_m2 != null ? Number(calc.Qp_Mcal_m2.toFixed(2)) : '',
                calc.Qp_MJ_m2 != null ? Number(calc.Qp_MJ_m2.toFixed(2)) : '',
                calc.nivel != null ? calc.nivel : '',
                calc.riesgo || 'SIN EVALUAR',
                (m.errores || []).length,
                eqResumen
            ]);
        });

        [wsDatos, wsRes].forEach(function (ws) {
            ws.columns.forEach(function (col) { col.width = 18; });
        });

        var buf = await wb.xlsx.writeBuffer();
        var blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'Carga_Fuego_Unificada_' + (cfg.moduleId || 'modulo') + '.xlsx';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        closeExportModal();
    };

    // ==================== MAPAS Y FOTOS ====================
    var singleMap = null;
    var allMap = null;

    window.openMapModalByIndex = function (index) {
        var m = measurements[index];
        if (!m) return;
        document.getElementById('mapCardPointName').textContent = m.num + ' — ' + m.sector_name;
        document.getElementById('mapCardLocationDesc').textContent = m.location || 'Ubicación registrada';
        document.getElementById('mapCardRiskBadge').textContent = (m.risk_riesgo_upper || 'BAJO');
        var lat = m.latitude != null ? Number(m.latitude) : -16.5;
        var lng = m.longitude != null ? Number(m.longitude) : -68.15;
        document.getElementById('mapCardCoords').textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
        document.getElementById('openInGoogleMapsBtn').href = 'https://maps.google.com/?q=' + lat + ',' + lng;
        openModal('mapLocationModal');
        setTimeout(function () {
            if (!window.L) return;
            if (singleMap) { singleMap.remove(); singleMap = null; }
            singleMap = L.map('mapContainerLeaflet').setView([lat, lng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(singleMap);
            L.marker([lat, lng]).addTo(singleMap).bindPopup(escapeHtml(m.sector_name)).openPopup();
        }, 120);
    };
    window.closeMapModal = function () { closeModal('mapLocationModal'); };

    window.openAllLocationsModal = function () {
        openModal('allLocationsModal');
        setTimeout(function () {
            if (!window.L) return;
            if (allMap) { allMap.remove(); allMap = null; }
            var pts = measurements.filter(function (m) { return m.latitude != null && m.longitude != null; });
            var center = pts.length ? [pts[0].latitude, pts[0].longitude] : [-16.5, -68.15];
            allMap = L.map('allLocationsMapLeaflet').setView(center, 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(allMap);
            pts.forEach(function (m) {
                L.marker([m.latitude, m.longitude]).addTo(allMap).bindPopup(escapeHtml(m.num + ' — ' + m.sector_name + ' (' + m.risk_riesgo_upper + ')'));
            });
        }, 120);
    };
    window.closeAllLocationsModal = function () { closeModal('allLocationsModal'); };

    var photoGallery = { urls: [], idx: 0 };
    window.openPhotoGalleryFromIndex = function (index) {
        var m = measurements[index];
        if (!m || !m.images || !m.images.length) return;
        photoGallery.urls = m.images;
        photoGallery.idx = 0;
        renderPhotoViewer();
        openModal('photoViewerModal');
    };
    function renderPhotoViewer() {
        var img = document.getElementById('photoViewerImg');
        if (img) img.src = photoGallery.urls[photoGallery.idx] || '';
        var cnt = document.getElementById('photoViewerCounter');
        if (cnt) {
            cnt.style.display = 'inline-block';
            cnt.textContent = 'Foto ' + (photoGallery.idx + 1) + ' de ' + photoGallery.urls.length;
        }
        var prev = document.getElementById('photoViewerPrevBtn');
        var next = document.getElementById('photoViewerNextBtn');
        if (prev) prev.style.display = photoGallery.urls.length > 1 ? 'grid' : 'none';
        if (next) next.style.display = photoGallery.urls.length > 1 ? 'grid' : 'none';
    }
    window.navigatePhotoViewer = function (delta) {
        if (!photoGallery.urls.length) return;
        photoGallery.idx = (photoGallery.idx + delta + photoGallery.urls.length) % photoGallery.urls.length;
        renderPhotoViewer();
    };
    window.closePhotoViewer = function () { closeModal('photoViewerModal'); };
})();
