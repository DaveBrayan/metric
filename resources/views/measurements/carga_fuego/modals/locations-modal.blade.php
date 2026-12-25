<div class="modal-backdrop-custom" id="allLocationsModal" role="dialog" aria-modal="true" aria-labelledby="allLocationsModalTitle">
    <div class="modal-dialog-illumination" style="max-width: 1050px; width: 95%;">
        <div class="modal-header-custom">
            <div>
                <h2 id="allLocationsModalTitle" style="font-size: 17px; margin: 0; font-weight: 800; color: var(--ink);">Mapa de Áreas — Carga de Fuego Unificada</h2>
                <span style="font-size: 12px; color: #64748b;">{{ $totalMeasurements }} área(s) evaluada(s)</span>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeAllLocationsModal()" aria-label="Cerrar">✕</button>
        </div>
        <div class="modal-body-custom" style="padding: 18px 22px;">
            <div id="allLocationsMapLeaflet" style="height: 440px; border-radius: 10px;"></div>
        </div>
        <div class="modal-footer-custom">
            <button type="button" class="btn-primary-hero-action" onclick="closeAllLocationsModal()">Cerrar</button>
        </div>
    </div>
</div>
