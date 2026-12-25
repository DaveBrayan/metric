<div class="modal-backdrop-custom" id="fireTablesModal" role="dialog" aria-modal="true" aria-labelledby="fireTablesModalTitle">
    <div class="modal-dialog-illumination" style="max-width: 960px; width: 95%;">
        <div class="modal-header-custom">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 9px; background: #fffbeb; color: #d97706; display: grid; place-items: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect width="18" height="18" x="3" y="3" rx="2" /><path d="M3 9h18" /><path d="M3 15h18" /><path d="M9 3v18" />
                    </svg>
                </div>
                <div>
                    <h2 id="fireTablesModalTitle" style="font-size: 17px; margin: 0; font-weight: 800; color: var(--ink);">Tablas Normativas — Carga de Fuego Unificada</h2>
                    <span style="font-size: 12px; color: #64748b;">Cálculo ponderado por área según NB 58005 / Documento 4</span>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeFireTablesModal()" aria-label="Cerrar">✕</button>
        </div>

        <div class="modal-body-custom" style="padding: 20px 24px; max-height: 75vh; overflow-y: auto;">
            <h4 style="margin: 0 0 8px; font-weight: 800; color: #0f172a;">1. Tipos de Ítem y Fórmulas Exclusivas</h4>
            <table class="tech-normative-table" style="margin-bottom: 18px;">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Campos obligatorios (&gt; 0)</th>
                        <th>Fórmula de Energía del Ítem (Mcal)</th>
                        <th>Unidad fija</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td><strong>Peso</strong></td><td>cantidad, peso_kg, valor</td><td>cantidad × peso_kg × valor × Ci</td><td><strong>Mcal/kg</strong></td></tr>
                    <tr><td><strong>Producción</strong></td><td>cantidad, largo, ancho, valor</td><td>cantidad × largo × ancho × valor × Ci</td><td><strong>Mcal/m²</strong></td></tr>
                    <tr><td><strong>Almacenamiento</strong></td><td>cantidad, largo, ancho, alto, valor</td><td>cantidad × largo × ancho × alto × valor × Ci</td><td><strong>Mcal/m³</strong></td></tr>
                </tbody>
            </table>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <h4 style="margin: 0 0 8px; font-weight: 800; color: #0f172a;">2. Peligrosidad del Material (Ci)</h4>
                    <table class="tech-normative-table">
                        <thead><tr><th>Valor Ci</th><th>Descripción</th></tr></thead>
                        <tbody>
                            <tr><td><strong>1.0</strong></td><td>Bajo (combustibilidad baja)</td></tr>
                            <tr><td><strong>1.3</strong></td><td>Medio (combustibilidad media)</td></tr>
                            <tr><td><strong>1.6</strong></td><td>Alto (combustibilidad alta, inflamables)</td></tr>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h4 style="margin: 0 0 8px; font-weight: 800; color: #0f172a;">3. Riesgo de Activación (Ra)</h4>
                    <table class="tech-normative-table">
                        <thead><tr><th>Valor Ra</th><th>Descripción</th></tr></thead>
                        <tbody>
                            <tr><td><strong>1.0</strong></td><td>Bajo</td></tr>
                            <tr><td><strong>1.5</strong></td><td>Medio</td></tr>
                            <tr><td><strong>3.0</strong></td><td>Alto (el mayor del área aplica 1 vez al final)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <h4 style="margin: 0 0 8px; font-weight: 800; color: #0f172a;">4. Escala de Niveles de Riesgo Intrínseco (Qp)</h4>
            <table class="tech-normative-table">
                <thead>
                    <tr><th>Qp (Mcal/m²)</th><th>≤ 100</th><th>≤ 200</th><th>≤ 300</th><th>≤ 400</th><th>≤ 800</th><th>≤ 1600</th><th>≤ 3200</th><th>&gt; 3200</th></tr>
                </thead>
                <tbody>
                    <tr><td><strong>Nivel</strong></td><td>1</td><td>2</td><td>3</td><td>4</td><td>5</td><td>6</td><td>7</td><td>8</td></tr>
                    <tr><td><strong>Riesgo</strong></td><td>BAJO</td><td>BAJO</td><td>MEDIO</td><td>MEDIO</td><td>MEDIO</td><td>ALTO</td><td>ALTO</td><td>ALTO</td></tr>
                </tbody>
            </table>
        </div>

        <div class="modal-footer-custom">
            <button type="button" class="btn-secondary-subtle" onclick="closeFireTablesModal()">Cerrar</button>
        </div>
    </div>
</div>
