<!-- 1. Encabezado y Navegación del Módulo de Ergonomía REBA -->
<div class="illumination-header-banner">
    <div>
        <h1>
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="5" r="3" />
                <path d="M6.5 9a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1" />
                <path d="M17.5 9a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1" />
                <path d="M9 11v8a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2v-8" />
            </svg>
            <span>Ergonomía REBA</span>
        </h1>
    </div>

    <div class="header-action-group">
        <a href="{{ route('modules.index', ['proyecto' => $module->project_id ?? null]) }}"
            class="btn-secondary-subtle">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12" />
                <polyline points="12 19 5 12 12 5" />
            </svg>
            <span>Volver a Módulos</span>
        </a>

        <!-- Botón Ubicaciones (Modal con todos los puestos y evaluadores) -->
        <button type="button" class="btn-secondary-subtle" onclick="openAllLocationsModal()"
            title="Ver mapa satelital con todos los puestos de trabajo evaluados">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.3"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                <circle cx="12" cy="10" r="3" />
            </svg>
            <span>Ubicaciones</span>
        </button>

        <!-- Botón Exportar (Planilla Excel y Reporte Fotográfico) -->
        <button type="button" class="btn-secondary-subtle" onclick="openExportModal()"
            title="Exportar planilla técnica oficial o catálogo fotográfico REBA">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.3"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            <span>Exportar</span>
        </button>

        <!-- Botón Prompts (Asistente IA y Análisis Técnico) -->
        <button type="button" class="btn-secondary-subtle" onclick="openRebaPromptsModal()"
            title="Prompts y análisis técnico especializado con Asistente IA">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3Z"/>
                <path d="M18 15h6"/>
                <path d="M21 12v6"/>
            </svg>
            <span>Prompts</span>
        </button>

        <!-- Botón Informe (Tablas Normativas, Anexo 2 & Reporte Word) -->
        <a href="{{ route('modules.ergonomia_reba.report', $module->id) }}" class="btn-secondary-subtle"
            title="Ver Informe, Anexo 2 y Tablas Normativas REBA">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.3"
                stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="18" x="3" y="3" rx="2" />
                <path d="M3 9h18" />
                <path d="M3 15h18" />
                <path d="M9 3v18" />
            </svg>
            <span>Informe</span>
        </a>

        <!-- Botón Principal: Nueva Evaluación REBA (Tema Celeste / Cyan) -->
                <!-- Botón Papelera (Registros eliminados recuperables) -->
        <a href="{{ route('trash.index', ['module_id' => $module->id ?? null]) }}" class="btn-secondary-subtle"
            title="Ver mediciones eliminadas en la Papelera de Reciclaje">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6" />
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
            </svg>
            <span>Papelera</span>
        </a>
        <button type="button" class="btn-primary-hero-action" onclick="openCreateRebaModal()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Nueva Evaluación REBA</span>
        </button>
    </div>
</div>