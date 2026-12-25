<div class="modal-backdrop-custom" id="mapLocationModal" role="dialog" aria-modal="true" aria-labelledby="mapModalTitle">
    <div class="modal-dialog-illumination" style="max-width: 820px;">
        <div class="modal-header-custom">
            <div>
                <h2 id="mapModalTitle" style="font-size: 17px; margin: 0;">Ubicación del Área en Mapa</h2>
                <span id="mapModalSubtitle" style="font-size: 12px; color: #64748b;">Carga de Fuego Unificada</span>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeMapModal()" aria-label="Cerrar">✕</button>
        </div>
        <div class="modal-body-custom" style="padding: 18px 22px;">
            <div class="map-card-info-grid">
                <div>
                    <div style="font-size: 14px; font-weight: 800; color: var(--ink);" id="mapCardPointName">Área</div>
                    <div style="font-size: 12.5px; color: #64748b; margin: 3px 0 6px;" id="mapCardLocationDesc">Ubicación</div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span id="mapCardRiskBadge" class="fire-risk-badge emerald" style="font-size: 11.5px; padding: 3px 8px;">BAJO</span>
                        <span id="mapCardCoords" style="font-family: monospace; font-size: 11.5px; background: #fff; border: 1px solid #cbd5e1; padding: 3px 7px; border-radius: 6px;">—</span>
                    </div>
                </div>
            </div>
            <div id="mapContainerLeaflet" style="height: 360px; border-radius: 10px; margin-top: 12px;"></div>
        </div>
        <div class="modal-footer-custom" style="justify-content: space-between;">
            <a id="openInGoogleMapsBtn" href="#" target="_blank" rel="noopener noreferrer" class="btn-secondary-subtle">Abrir en Google Maps</a>
            <button type="button" class="btn-primary-hero-action" onclick="closeMapModal()">Cerrar</button>
        </div>
    </div>
</div>
