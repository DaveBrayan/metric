@extends('layouts.app')

@section('title', 'Módulos de Medición & Monitoreo — Metric v2 Pachabol')

@push('styles')
<style>
/* ==========================================================================
   MODAL STYLES (Garantizado: Idéntico a Responsables y Proyectos)
   ========================================================================== */
.modal-backdrop-custom {
    position: fixed !important;
    inset: 0 !important;
    background: rgba(15, 28, 46, 0.68) !important;
    backdrop-filter: blur(10px) !important;
    -webkit-backdrop-filter: blur(10px) !important;
    z-index: 9999 !important;
    display: none !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 20px !important;
}

.modal-backdrop-custom.open {
    display: flex !important;
}

.modal-dialog-modules {
    width: 100%;
    max-width: 980px;
    background: #ffffff;
    border: 1px solid rgba(226, 232, 240, 0.95);
    border-radius: 20px;
    box-shadow: 0 35px 80px -15px rgba(15, 28, 46, 0.38);
    overflow: hidden;
    animation: scaleInModal 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes scaleInModal {
    0% { transform: scale(0.94) translateY(12px); opacity: 0; }
    100% { transform: scale(1) translateY(0); opacity: 1; }
}

.modal-header-custom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 26px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}

.modal-header-title h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 19px;
    font-weight: 800;
    color: var(--ink);
    margin: 0 0 3px 0;
}

.modal-header-title p {
    font-size: 13px;
    color: #64748b;
    margin: 0;
}

.btn-close-modal {
    border: 0;
    background: #f1f5f9;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    color: #64748b;
    cursor: pointer;
    font-size: 16px;
    transition: all 0.2s ease;
}

.btn-close-modal:hover {
    background: #e2e8f0;
    color: #0f1c2e;
}

.modal-body-custom {
    padding: 24px 26px;
    max-height: 74vh;
    overflow-y: auto;
    background: #ffffff;
}

.modal-footer-custom {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    padding: 16px 26px;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}

.form-row-grid-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}

@media (max-width: 600px) {
    .form-row-grid-2col {
        grid-template-columns: 1fr;
    }
}

.form-field-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 16px;
}

.form-field-label {
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    display: flex;
    align-items: center;
    gap: 4px;
}

.form-field-label .req {
    color: #ef4444;
}

.custom-form-input {
    width: 100%;
    height: 42px;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
    padding: 0 14px;
    font-size: 13.5px;
    color: #0f1c2e;
    outline: none;
    transition: all 0.2s ease;
    box-sizing: border-box;
}

.custom-form-input:focus {
    border-color: #10b9df;
    box-shadow: 0 0 0 3.5px rgba(16, 185, 223, 0.18);
}

textarea.custom-form-input {
    height: auto;
    padding: 10px 14px;
    resize: vertical;
    font-family: inherit;
    line-height: 1.45;
}

.custom-form-select {
    width: 100%;
    height: 42px;
    background: #ffffff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 14px center;
    background-size: 16px;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
    padding: 0 38px 0 14px;
    font-size: 13.5px;
    color: #0f1c2e;
    outline: none;
    cursor: pointer;
    appearance: none;
    transition: all 0.2s ease;
    box-sizing: border-box;
}

.custom-form-select:focus {
    border-color: #10b9df;
    box-shadow: 0 0 0 3.5px rgba(16, 185, 223, 0.18);
}

.btn-subtle-link {
    background: transparent;
    border: 0;
    color: #64748b;
    font-weight: 700;
    font-size: 13.5px;
    cursor: pointer;
    padding: 9px 18px;
    border-radius: 8px;
    transition: all 0.2s ease;
}

.btn-subtle-link:hover {
    color: #0f172a;
    background: #e2e8f0;
}

.btn-primary-hero-action {
    background: linear-gradient(135deg, #10b9df 0%, #0799a7 100%);
    color: #ffffff;
    border: none;
    border-radius: 9999px;
    padding: 10px 24px;
    font-weight: 700;
    font-size: 13.5px;
    cursor: pointer;
    box-shadow: 0 6px 18px -3px rgba(16, 185, 223, 0.4);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}

.btn-primary-hero-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 22px -3px rgba(16, 185, 223, 0.55);
}

.module-desc-cell {
    font-size: 12.5px;
    color: #475569;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 280px;
}

/* ==========================================================================
   TWO-COLUMN MODAL LAYOUT
   ========================================================================== */
.modal-two-columns-layout {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 24px;
}

@media (max-width: 860px) {
    .modal-two-columns-layout {
        grid-template-columns: 1fr;
        gap: 18px;
    }
}

.modal-col-left {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.modal-col-right {
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    padding: 16px 18px;
}

/* Equipment Selection in Column 2 */
.eq-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.badge-count-pill {
    background: #e2e8f0;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 9999px;
}

.eq-search-box {
    position: relative;
    width: 100%;
}

.eq-search-input {
    width: 100%;
    height: 38px;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
    padding: 0 12px 0 34px;
    font-size: 12.5px;
    color: #0f172a;
    outline: none;
    box-sizing: border-box;
    transition: all 0.2s ease;
}

.eq-search-input:focus {
    border-color: #10b9df;
    box-shadow: 0 0 0 3px rgba(16, 185, 223, 0.15);
}

.eq-search-icon {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
    color: #94a3b8;
}

.eq-cards-scroll-box {
    max-height: 330px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-right: 4px;
}

/* Equipment Item Card */
.equipment-item-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    padding: 9px 12px;
    cursor: pointer;
    transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    gap: 12px;
    user-select: none;
    position: relative;
}

.equipment-item-card:hover {
    border-color: #93c5fd;
    background: #fafcfe;
    transform: translateY(-1px);
}

.equipment-item-card.selected {
    border-color: #0284c7;
    background: #f0f9ff;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.14);
}

.eq-card-img-box {
    width: 46px;
    height: 46px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    overflow: hidden;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.eq-card-img-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.eq-card-info {
    flex: 1;
    min-width: 0;
}

.eq-card-name {
    font-size: 12.8px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    margin-bottom: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.equipment-item-card.selected .eq-card-name {
    color: #0369a1;
}

.eq-card-meta {
    font-size: 11.5px;
    color: #64748b;
    font-family: monospace;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.eq-card-sn-badge {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    padding: 1px 6px;
    border-radius: 5px;
    font-size: 10px;
    font-weight: 600;
    color: #475569;
}

.equipment-item-card.selected .eq-card-sn-badge {
    background: #e0f2fe;
    border-color: #bae6fd;
    color: #0369a1;
}

.eq-card-radio-indicator {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 1.8px solid #cbd5e1;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    transition: all 0.18s ease;
    color: transparent;
}

.equipment-item-card.selected .eq-card-radio-indicator {
    border-color: #0284c7;
    background: #0284c7;
    color: #ffffff;
}

/* Staff Multi-select Styling */
.staff-multiselect-scroll {
    max-height: 175px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px;
    background: #f8fafc;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
}

.staff-checkbox-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    cursor: pointer;
    transition: all 0.15s ease;
    user-select: none;
}

.staff-checkbox-item:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.staff-checkbox-item.checked {
    background: #f0fdf4;
    border-color: #86efac;
}

.staff-multi-check {
    width: 16px;
    height: 16px;
    accent-color: #059669;
    cursor: pointer;
}

.staff-item-info {
    flex: 1;
    min-width: 0;
}

.staff-item-name {
    font-size: 12.5px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.staff-item-role {
    font-size: 11px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Table Equipment Card */
.table-equipment-card {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 6px 10px;
    max-width: 270px;
    transition: all 0.2s ease;
}

.table-equipment-card:hover {
    border-color: #cbd5e1;
    background: #f1f5f9;
}

.table-eq-thumb {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    overflow: hidden;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.table-eq-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Staff Name Badges in Table */
.staff-name-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 700;
    line-height: 1.25;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}
.staff-name-badge.emerald { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
.staff-name-badge.cyan { background: #ecfeff; color: #0e7490; border-color: #a5f3fc; }
.staff-name-badge.blue { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
.staff-name-badge.amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.staff-name-badge.purple { background: #faf5ff; color: #7e22ce; border-color: #e9d5ff; }

/* Project Pill under Module Name */
.module-project-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: rgba(14, 165, 233, 0.08);
    border: 1px solid rgba(14, 165, 233, 0.22);
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    color: #0284c7;
    line-height: 1.25;
}

/* Points of Sampling & Progress Percentage */
.points-progress-cell {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 120px;
}
.points-fraction-text {
    font-family: 'Outfit', sans-serif;
    font-weight: 800;
    font-size: 13px;
    color: #0f1c2e;
}
.points-ratio-badge {
    font-size: 10.5px;
    font-weight: 700;
    padding: 1.5px 7px;
    border-radius: 9999px;
    display: inline-block;
}
.points-ratio-badge.pending { background: #f1f5f9; color: #64748b; }
.points-ratio-badge.active { background: #e0f2fe; color: #0284c7; }
.points-ratio-badge.done { background: #ecfdf5; color: #059669; }

.points-progress-track {
    width: 100%;
    height: 6px;
    background: #e2e8f0;
    border-radius: 9999px;
    overflow: hidden;
}
.points-progress-bar {
    height: 100%;
    border-radius: 9999px;
    transition: width 0.3s ease;
}
.points-progress-bar.pending { background: #94a3b8; }
.points-progress-bar.active { background: linear-gradient(90deg, #10b9df, #0284c7); }
.points-progress-bar.done { background: linear-gradient(90deg, #10b981, #059669); }

/* Table Column Fixed Layout */
table#modulesMasterTable {
    table-layout: fixed !important;
    width: 100% !important;
    min-width: 980px;
    border-collapse: separate;
    border-spacing: 0;
}
table#modulesMasterTable th {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
table#modulesMasterTable td {
    overflow: hidden;
    vertical-align: middle;
}

/* Staff more count badge (+N) */
.staff-name-badge.more-count {
    background: #f1f5f9;
    color: #475569;
    border: 1.5px dashed #94a3b8;
    font-weight: 800;
    cursor: help;
    font-size: 11.5px;
    padding: 2.5px 8px;
    border-radius: 6px;
    transition: all 0.2s ease;
}
.staff-name-badge.more-count:hover {
    background: var(--ink);
    color: #ffffff;
    border-color: var(--ink);
    border-style: solid;
}

/* Active Project Filter Banner */
.active-project-filter-banner {
    background: linear-gradient(135deg, rgba(240, 249, 255, 0.95) 0%, rgba(224, 242, 254, 0.85) 100%);
    border: 1.5px solid rgba(186, 230, 253, 0.95);
    border-radius: 14px;
    padding: 12px 18px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.08);
}
.active-prj-icon-badge {
    width: 36px;
    height: 36px;
    background: #ffffff;
    border-radius: 10px;
    display: grid;
    place-items: center;
    border: 1px solid rgba(186, 230, 253, 0.8);
    box-shadow: 0 2px 6px rgba(2, 132, 199, 0.1);
}
.btn-clear-project-filter {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #ffffff;
    border: 1px solid rgba(186, 230, 253, 0.9);
    color: #0369a1;
    font-size: 12.5px;
    font-weight: 700;
    padding: 7px 14px;
    border-radius: 9999px;
    text-decoration: none;
    transition: all 0.2s ease;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
}
.btn-clear-project-filter:hover {
    background: #0284c7;
    color: #ffffff;
    border-color: #0284c7;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
    transform: translateY(-1px);
}

/* Pagination Bar (10 Visibles por Página) */
.modules-pagination-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-top: 1px solid rgba(226, 232, 240, 0.9);
    background: #ffffff;
    border-bottom-left-radius: 16px;
    border-bottom-right-radius: 16px;
    flex-wrap: wrap;
    gap: 12px;
}
.modules-pagination-info {
    font-size: 13px;
    color: #64748b;
    font-weight: 600;
}
.modules-pagination-info strong {
    color: var(--ink);
    font-weight: 800;
}
.modules-pagination-controls {
    display: flex;
    align-items: center;
    gap: 6px;
}
.modules-pag-btn {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border-radius: 8px;
    border: 1px solid rgba(203, 213, 225, 0.85);
    background: #ffffff;
    color: #475569;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}
.modules-pag-btn:hover:not(:disabled) {
    border-color: #10b9df;
    color: #0284c7;
    background: #f0f9ff;
}
.modules-pag-btn.active {
    background: #0f1c2e;
    border-color: #0f1c2e;
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(15, 28, 46, 0.25);
}
.modules-pag-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
    background: #f8fafc;
}

/* Custom Modern Filter Dropdown */
.custom-filter-dropdown-wrap {
    position: relative;
    width: 270px;
    flex-shrink: 0;
    user-select: none;
}
.custom-filter-dropdown-btn {
    width: 100%;
    height: 40px;
    background: #ffffff;
    border: 1.5px solid rgba(203, 213, 225, 0.9);
    border-radius: var(--radius-full);
    padding: 0 16px 0 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    cursor: pointer;
    transition: all 0.25s var(--spring-ease);
    box-shadow: 0 2px 6px rgba(15, 28, 46, 0.04);
}
.custom-filter-dropdown-btn:hover {
    border-color: var(--cyan);
    box-shadow: 0 4px 12px rgba(16, 185, 223, 0.18);
    transform: translateY(-1px);
}
.custom-filter-dropdown-wrap.open .custom-filter-dropdown-btn {
    border-color: var(--cyan);
    box-shadow: 0 0 0 3.5px rgba(16, 185, 223, 0.22);
    background: #ffffff;
}
.dropdown-btn-left {
    display: flex;
    align-items: center;
    gap: 9px;
    overflow: hidden;
    white-space: nowrap;
}
.dropdown-btn-icon {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: linear-gradient(135deg, rgba(16, 185, 223, 0.15), rgba(7, 153, 167, 0.08));
    color: var(--cyan-dark);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.dropdown-btn-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--ink);
    text-overflow: ellipsis;
    overflow: hidden;
}
.dropdown-chevron-icon {
    color: #94a3b8;
    transition: transform 0.25s var(--spring-ease), color 0.2s ease;
    flex-shrink: 0;
}
.custom-filter-dropdown-wrap.open .dropdown-chevron-icon {
    transform: rotate(180deg);
    color: var(--cyan-dark);
}
/* Floating Dropdown Panel */
.custom-filter-dropdown-menu {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    width: 100%;
    min-width: 270px;
    background: #ffffff;
    border: 1px solid rgba(226, 232, 240, 0.95);
    border-radius: 14px;
    box-shadow: 0 14px 35px -5px rgba(15, 28, 46, 0.15), 0 4px 12px -2px rgba(15, 28, 46, 0.06);
    padding: 6px;
    max-height: 340px;
    overflow-y: auto;
    z-index: 1050;
    display: none;
    opacity: 0;
    transform: translateY(-6px) scale(0.97);
    transition: opacity 0.2s ease, transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.custom-filter-dropdown-menu::-webkit-scrollbar {
    width: 5px;
}
.custom-filter-dropdown-menu::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.custom-filter-dropdown-wrap.open .custom-filter-dropdown-menu {
    display: block;
    opacity: 1;
    transform: translateY(0) scale(1);
}
/* Dropdown Option Item */
.dropdown-option-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 9px;
    cursor: pointer;
    transition: all 0.18s ease;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}
.dropdown-option-item:hover {
    background: #f0f9ff;
    color: #0284c7;
    transform: translateX(3px);
}
.dropdown-option-item.active {
    background: linear-gradient(135deg, rgba(16, 185, 223, 0.12), rgba(2, 132, 199, 0.08));
    color: #0369a1;
    font-weight: 700;
}
.option-item-left {
    display: flex;
    align-items: center;
    gap: 9px;
}
.option-item-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #cbd5e1;
    flex-shrink: 0;
}
.dropdown-option-item.active .option-item-dot {
    background: var(--cyan);
    box-shadow: 0 0 6px rgba(16, 185, 223, 0.6);
}
.option-badge-count {
    font-size: 11px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 9999px;
    background: #f1f5f9;
    color: #64748b;
}
.dropdown-option-item.active .option-badge-count {
    background: rgba(14, 165, 233, 0.15);
    color: #0284c7;
}
.option-check-icon {
    display: none;
    color: #0284c7;
    flex-shrink: 0;
}
.dropdown-option-item.active .option-check-icon {
    display: block;
}
</style>
@endpush

@section('content')
    <!-- Header Banner -->
    <div class="admins-header-banner">
        <div>
            <h1>Módulos de Medición & Monitoreo</h1>
            <p>Administración de tipos de monitoreo ambiental, equipos asignados, personal de campo y puntos de muestreo.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <a href="{{ route('projects.index') }}" class="date-capsule" style="text-decoration: none;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                <span>Volver a Proyectos</span>
            </a>
            @if(!empty($activeProject))
                <a href="{{ route('photo_reports.index', ['proyecto' => $activeProject->id]) }}"
                   class="btn-secondary-subtle"
                   style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 10px 18px; border-radius: 12px; font-weight: 700; color: #0284c7; background: #e0f2fe; border: 1.5px solid #bae6fd; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(2, 132, 199, 0.08);"
                   title="Ver y generar reporte fotográfico mosaico de los monitoreos de este proyecto">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                    <span>Reporte Fotográfico</span>
                </a>
            @endif
            <button type="button" class="btn-primary-hero-action" onclick="openCreateModuleModal()">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Nuevo Módulo</span>
            </button>
        </div>
    </div>

    @if(!empty($activeProject))
        <!-- Active Project Filter Banner -->
        <div class="active-project-filter-banner">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div class="active-prj-icon-badge">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #0284c7;">
                        Filtrando Módulos del Proyecto
                    </div>
                    <div style="font-size: 15px; font-weight: 800; color: var(--ink); display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span>{{ $activeProject->name }}</span>
                        @if(!empty($activeProject->code))
                            <span style="font-family: monospace; font-size: 11.5px; color: #0369a1; background: rgba(14, 165, 233, 0.12); padding: 2px 7px; border-radius: 6px; font-weight: 700;">
                                {{ $activeProject->code }}
                            </span>
                        @endif
                        @if(!empty($activeProject->company))
                            <span style="font-size: 13px; font-weight: 600; color: #64748b;">
                                — {{ $activeProject->company->name }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('projects.live_monitoring', $activeProject->id) }}" class="btn-primary" style="display: inline-flex; align-items: center; gap: 7px; background: linear-gradient(135deg, #059669, #10b981); border: 1px solid #059669; padding: 7px 14px; font-size: 12.5px; font-weight: 700; border-radius: 10px; color: white; text-decoration: none; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.28);">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/>
                        <path d="M2 12h20"/>
                    </svg>
                    <span>Radar en Tiempo Real</span>
                </a>
                <a href="{{ route('modules.index') }}" class="btn-clear-project-filter" title="Quitar filtro y ver todos los módulos">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    <span>Ver Todos los Módulos</span>
                </a>
            </div>
        </div>
    @endif

    <!-- Master Table Panel -->
    <div class="glass-card panel-box">
        <!-- Module Filter Dropdown & Quick Search -->
        <div class="table-head-action-bar" style="margin-bottom: 20px;">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; width: 100%;">
                <!-- Custom Modern Floating Dropdown (Lado Izquierdo del Buscador) -->
                <div class="custom-filter-dropdown-wrap" id="moduleFilterDropdownWrap">
                    <button type="button" class="custom-filter-dropdown-btn" id="moduleFilterDropdownBtn" onclick="toggleModuleFilterDropdown(event)" aria-haspopup="listbox" aria-expanded="false">
                        <div class="dropdown-btn-left">
                            <span class="dropdown-btn-icon">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                                </svg>
                            </span>
                            <span class="dropdown-btn-label" id="selectedModuleLabel">Todos los Módulos ({{ count($modulesData) }})</span>
                        </div>
                        <svg class="dropdown-chevron-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>

                    <div class="custom-filter-dropdown-menu" id="moduleFilterDropdownMenu" role="listbox">
                        <div class="dropdown-option-item active" data-value="all" onclick="selectCustomModuleFilter('all', 'Todos los Módulos ({{ count($modulesData) }})')">
                            <div class="option-item-left">
                                <span class="option-item-dot"></span>
                                <span>Todos los Módulos</span>
                            </div>
                            <span class="option-badge-count">{{ count($modulesData) }}</span>
                        </div>
                        <div class="dropdown-option-item" data-value="dosimetria" onclick="selectCustomModuleFilter('dosimetria', 'Dosimetría')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #3b82f6;"></span>
                                <span>Dosimetría</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="carga_fuego" onclick="selectCustomModuleFilter('carga_fuego', 'Carga de Fuego')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #ea580c;"></span>
                                <span>Carga de Fuego</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="ergonomia_reba" onclick="selectCustomModuleFilter('ergonomia_reba', 'Ergonomía REBA')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0284c7;"></span>
                                <span>Ergonomía REBA</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="ergonomia_rosa" onclick="selectCustomModuleFilter('ergonomia_rosa', 'Ergonomía ROSA')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0284c7;"></span>
                                <span>Ergonomía ROSA</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="estres_calor" onclick="selectCustomModuleFilter('estres_calor', 'Estrés Térmico (Calor)')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #f97316;"></span>
                                <span>Estrés Térmico (Calor)</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="estres_frio" onclick="selectCustomModuleFilter('estres_frio', 'Estrés Térmico (Frío)')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #06b6d4;"></span>
                                <span>Estrés Térmico (Frío)</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="gases" onclick="selectCustomModuleFilter('gases', 'Gases')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #8b5cf6;"></span>
                                <span>Gases</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="iluminacion" onclick="selectCustomModuleFilter('iluminacion', 'Iluminación')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #eab308;"></span>
                                <span>Iluminación</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="inspeccion_fotografica" onclick="selectCustomModuleFilter('inspeccion_fotografica', 'Inspección Fotográfica')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0284c7;"></span>
                                <span>Inspección Fotográfica</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="opacidad" onclick="selectCustomModuleFilter('opacidad', 'Opacidad')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #64748b;"></span>
                                <span>Opacidad</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="particulas" onclick="selectCustomModuleFilter('particulas', 'Partículas Ocupacionales')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0284c7;"></span>
                                <span>Partículas Ocupacionales</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="particulas_ambientales" onclick="selectCustomModuleFilter('particulas_ambientales', 'Partículas Ambientales')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0ea5e9;"></span>
                                <span>Partículas Ambientales</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="ruido_ambiental" onclick="selectCustomModuleFilter('ruido_ambiental', 'Ruido Ambiental')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0284c7;"></span>
                                <span>Ruido Ambiental</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="ruido" onclick="selectCustomModuleFilter('ruido', 'Ruido Ocupacional')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0f172a;"></span>
                                <span>Ruido Ocupacional</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="ventilacion" onclick="selectCustomModuleFilter('ventilacion', 'Ventilación')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #14b8a6;"></span>
                                <span>Ventilación</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="vibracion" onclick="selectCustomModuleFilter('vibracion', 'Vibración')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #eab308;"></span>
                                <span>Vibración</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="dropdown-option-item" data-value="contaminantes_quimicos" onclick="selectCustomModuleFilter('contaminantes_quimicos', 'Contaminantes Químicos')">
                            <div class="option-item-left">
                                <span class="option-item-dot" style="background: #0d9488;"></span>
                                <span>Contaminantes Químicos</span>
                            </div>
                            <svg class="option-check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Buscador Rápido -->
                <div class="table-quick-search-box" style="flex: 1; min-width: 260px; max-width: 440px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="search-icon-pos">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input 
                        type="text" 
                        id="modulesSearchInput" 
                        class="table-search-input" 
                        placeholder="Buscar por módulo, descripción, equipo o personal..." 
                        onkeyup="searchModulesLiveTable()"
                    >
                </div>
            </div>
        </div>

        <div class="table-responsive-box">
            <table class="modern-table" id="modulesMasterTable">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">#</th>
                        <th style="width: 25%;">Tipo de Módulo & Proyecto</th>
                        <th style="width: 22%;">Personal de Campo Asignado</th>
                        <th style="width: 24%;">Equipos de Medición</th>
                        <th style="width: 165px;">Puntos de Muestreo & Avance</th>
                        <th style="width: 140px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="modulesTableBody">
                    @forelse($modulesData as $item)
                        @php
                            $staffSearchNames = !empty($item['staff_members'])
                                ? implode(' ', array_column($item['staff_members'], 'name'))
                                : ($item['staff_name'] ?? '');
                            $rawSearch = $item['module_name'] . ' ' . $item['module_key'] . ' ' . $item['project_name'] . ' ' . ($item['project_code'] ?? '') . ' ' . ($item['project_company'] ?? '') . ' ' . $item['description'] . ' ' . $staffSearchNames . ' ' . $item['equipment'];
                        @endphp
                        <tr class="module-data-row" 
                            data-module-type="{{ $item['module_key'] }}"
                            data-project-id="{{ $item['project_id'] }}"
                            data-search="{{ mb_strtolower($rawSearch) }}">
                            
                            <!-- 1. # -->
                            <td style="font-family: 'Outfit', sans-serif; font-weight: 800; color: #94a3b8; font-size: 14px; text-align: center;">
                                {{ $item['num'] }}
                            </td>

                            <!-- 2. Tipo de Módulo & Proyecto Asignado -->
                            <td>
                                @if($item['module_key'] === 'iluminacion')
                                    <a href="{{ route('modules.illumination', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Iluminación">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'ventilacion')
                                    <a href="{{ route('modules.ventilation', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Ventilación">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'dosimetria' || $item['module_key'] === 'dosimetry')
                                    <a href="{{ route('modules.dosimetry', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Dosimetría">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'ruido' || $item['module_key'] === 'ruido_ocupacional')
                                    <a href="{{ route('modules.ruido_ocupacional', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Ruido Ocupacional">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'ruido_ambiental')
                                    <a href="{{ route('modules.ruido_ambiental', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Ruido Ambiental">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'opacidad' || $item['module_key'] === 'opacity')
                                    <a href="{{ route('modules.opacity', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Opacidad">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'estres_calor' || $item['module_key'] === 'heat_stress')
                                    <a href="{{ route('modules.heat_stress', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Estrés Térmico (Calor)">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'estres_frio' || $item['module_key'] === 'cold_stress')
                                    <a href="{{ route('modules.cold_stress', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Estrés Térmico (Frío)">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif(in_array($item['module_key'], ['carga_fuego', 'carga_fuego_actividad', 'fuego_actividad', 'carga_fuego_peso', 'fuego_peso']))
                                    <a href="{{ route('modules.fire_load', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Carga de Fuego Unificada">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'ergonomia_reba' || $item['module_key'] === 'ergonomia')
                                    <a href="{{ route('modules.ergonomia_reba', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Ergonomía REBA">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'ergonomia_rosa' || $item['module_key'] === 'rosa')
                                    <a href="{{ route('modules.ergonomia_rosa', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Ergonomía ROSA">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'gases' || $item['module_key'] === 'gas')
                                    <a href="{{ route('modules.gases', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Gases">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'inspeccion_fotografica' || $item['module_key'] === 'fotografica')
                                    <a href="{{ route('modules.photographic_inspection', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Inspección Fotográfica">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'particulas' || $item['module_key'] === 'particles')
                                    <a href="{{ route('modules.particulas', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Partículas Ocupacionales">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'particulas_ambientales' || $item['module_key'] === 'particulas_amb')
                                    <a href="{{ route('modules.particulas_ambientales', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Partículas Ambientales">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'vibracion' || $item['module_key'] === 'vibraciones' || $item['module_key'] === 'vibration')
                                    <a href="{{ route('modules.vibracion', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Vibración Ocupacional">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @elseif($item['module_key'] === 'contaminantes_quimicos' || $item['module_key'] === 'quimicos' || $item['module_key'] === 'contaminante_quimico')
                                    <a href="{{ route('modules.contaminantes_quimicos', $item['id']) }}" style="text-decoration: none; display: block;" title="Ingresar a Monitoreo de Contaminantes Químicos">
                                        <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <span>{{ $item['module_name'] }}</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        </div>
                                    </a>
                                @else
                                    <div style="font-weight: 800; color: #0284c7; font-size: 13.5px; margin-bottom: 4px;">
                                        {{ $item['module_name'] }}
                                    </div>
                                @endif
                                <div class="module-project-pill" title="Proyecto Asignado">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                    </svg>
                                    <span style="font-weight: 700;">{{ $item['project_name'] }}</span>
                                    @if(!empty($item['project_code']))
                                        <span style="font-family: monospace; opacity: 0.8; font-size: 10px;">({{ $item['project_code'] }})</span>
                                    @endif
                                </div>
                            </td>

                            <!-- 3. Personal de Campo Asignado (Nombres en Badges con límite +N) -->
                            <td>
                                @if(!empty($item['staff_members']) && count($item['staff_members']) > 0)
                                    @php
                                        $maxVisibleStaff = 2;
                                        $visibleStaff = array_slice($item['staff_members'], 0, $maxVisibleStaff);
                                        $remainingStaff = array_slice($item['staff_members'], $maxVisibleStaff);
                                        $remainingCount = count($remainingStaff);
                                        $remainingNames = implode(', ', array_column($remainingStaff, 'name'));
                                    @endphp
                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 5px;">
                                        @foreach($visibleStaff as $stf)
                                            <span class="staff-name-badge {{ $stf['theme'] ?? 'cyan' }}" title="{{ $stf['role'] ?? 'Técnico de Campo' }}">
                                                {{ $stf['name'] }}
                                            </span>
                                        @endforeach
                                        @if($remainingCount > 0)
                                            <span class="staff-name-badge more-count" title="Otros miembros asignados: {{ $remainingNames }}">
                                                +{{ $remainingCount }}
                                            </span>
                                        @endif
                                    </div>
                                @elseif(!empty($item['staff_name']) && $item['staff_name'] !== 'Por Asignar')
                                    <span class="staff-name-badge {{ $item['staff_theme'] ?? 'cyan' }}">
                                        {{ $item['staff_name'] }}
                                    </span>
                                @else
                                    <span style="font-size: 12px; color: #94a3b8; font-style: italic;">Por Asignar</span>
                                @endif
                            </td>

                            <!-- 4. Equipos de Medición (Card con Imagen - Sin S/N) -->
                            <td>
                                <div class="table-equipment-card">
                                    <div class="table-eq-thumb">
                                        @if(!empty($item['equipment_image']))
                                            <img src="{{ $item['equipment_image'] }}" alt="Equipo">
                                        @else
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 9 6 6"/><path d="m15 9-6 6"/>
                                            </svg>
                                        @endif
                                    </div>
                                    <div style="min-width: 0; flex: 1;">
                                        <div style="font-weight: 700; color: var(--ink); font-size: 12.5px; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $item['equipment_name'] }}">
                                            {{ $item['equipment_name'] }}
                                        </div>
                                        @if(!empty($item['equipment_model']))
                                            <div style="font-size: 11px; color: #64748b; font-family: monospace; line-height: 1.2; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                {{ $item['equipment_model'] }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- 5. Puntos de Muestreo & Avance (ej. 0/50 y %) -->
                            <td>
                                <div class="points-progress-cell">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                        <span class="points-fraction-text">
                                            {{ $item['points_fraction'] }} Puntos
                                        </span>
                                        <span class="points-ratio-badge {{ $item['points_ratio'] >= 100 ? 'done' : ($item['points_ratio'] > 0 ? 'active' : 'pending') }}" title="{{ !empty($item['points_exceeded']) ? 'Supera los puntos programados (' . ($item['points_raw_ratio'] ?? 100) . '%)' : 'Avance porcentual' }}">
                                            {{ $item['points_ratio'] }}%{{ !empty($item['points_exceeded']) ? ' (+)' : '' }}
                                        </span>
                                    </div>
                                    <div class="points-progress-track">
                                        <div class="points-progress-bar {{ $item['points_ratio'] >= 100 ? 'done' : ($item['points_ratio'] > 0 ? 'active' : 'pending') }}" style="width: {{ $item['points_ratio'] }}%;"></div>
                                    </div>
                                </div>
                            </td>

                            <!-- 6. Acciones -->
                            <td>
                                <div class="admin-actions-cell" style="justify-content: flex-end; gap: 8px;">
                                    @if($item['module_key'] === 'iluminacion')
                                        <!-- Ver Mediciones de Iluminación -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.illumination', $item['id']) }}'" title="Monitoreo de Iluminación (Ver Mediciones)" aria-label="Ver Mediciones de Iluminación">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="4"/>
                                                <path d="M12 2v2"/>
                                                <path d="M12 20v2"/>
                                                <path d="m4.93 4.93 1.41 1.41"/>
                                                <path d="m17.66 17.66 1.41 1.41"/>
                                                <path d="M2 12h2"/>
                                                <path d="M20 12h2"/>
                                                <path d="m6.34 17.66-1.41 1.41"/>
                                                <path d="m19.07 4.93-1.41 1.41"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'ventilacion')
                                        <!-- Ver Mediciones de Ventilación -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.ventilation', $item['id']) }}'" title="Monitoreo de Ventilación (Ver Mediciones)" aria-label="Ver Mediciones de Ventilación">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/>
                                                <path d="M9.6 4.6A2 2 0 1 1 11 8H2"/>
                                                <path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'dosimetria' || $item['module_key'] === 'dosimetry')
                                        <!-- Ver Mediciones de Dosimetría de Ruido -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.dosimetry', $item['id']) }}'" title="Monitoreo de Dosimetría (Ver Mediciones)" aria-label="Ver Mediciones de Dosimetría">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                                                <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                                                <line x1="12" y1="19" x2="12" y2="22" />
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'ruido' || $item['module_key'] === 'ruido_ocupacional')
                                        <!-- Ver Mediciones de Ruido Ocupacional -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.ruido_ocupacional', $item['id']) }}'" title="Monitoreo de Ruido Ocupacional (Ver Mediciones)" aria-label="Ver Mediciones de Ruido Ocupacional">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 10v3"/>
                                                <path d="M6 6v11"/>
                                                <path d="M10 3v18"/>
                                                <path d="M14 8v7"/>
                                                <path d="M18 5v13"/>
                                                <path d="M22 10v3"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'ruido_ambiental')
                                        <!-- Ver Mediciones de Ruido Ambiental -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.ruido_ambiental', $item['id']) }}'" title="Monitoreo de Ruido Ambiental (Ver Mediciones)" aria-label="Ver Mediciones de Ruido Ambiental">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 10v4"/>
                                                <path d="M6 6v12"/>
                                                <path d="M10 3v18"/>
                                                <path d="M14 7v10"/>
                                                <path d="M18 5v14"/>
                                                <path d="M22 10v4"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'opacidad' || $item['module_key'] === 'opacity')
                                        <!-- Ver Mediciones de Opacidad -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.opacity', $item['id']) }}'" title="Monitoreo de Opacidad (Ver Mediciones)" aria-label="Ver Mediciones de Opacidad">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.5 2.8C2.1 10.9 2 11.2 2 11.5V16c0 .6.4 1 1 1h2"/>
                                                <circle cx="7" cy="17" r="2"/>
                                                <path d="M9 17h6"/>
                                                <circle cx="17" cy="17" r="2"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'estres_calor' || $item['module_key'] === 'heat_stress')
                                        <!-- Ver Mediciones de Estrés Térmico (Calor) -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.heat_stress', $item['id']) }}'" title="Monitoreo de Estrés Térmico (Calor) (Ver Mediciones)" aria-label="Ver Mediciones de Estrés Térmico (Calor)">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="4"/>
                                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'estres_frio' || $item['module_key'] === 'cold_stress')
                                        <!-- Ver Mediciones de Estrés Térmico (Frío) -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.cold_stress', $item['id']) }}'" title="Monitoreo de Estrés Térmico (Frío) (Ver Mediciones)" aria-label="Ver Mediciones de Estrés Térmico (Frío)">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>
                                            </svg>
                                        </button>
                                    @elseif(in_array($item['module_key'], ['carga_fuego', 'carga_fuego_actividad', 'fuego_actividad', 'carga_fuego_peso', 'fuego_peso']))
                                        <!-- Ver Áreas de Carga de Fuego Unificada -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.fire_load', $item['id']) }}'" title="Carga de Fuego Unificada (Ver Áreas)" aria-label="Ver Áreas de Carga de Fuego">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 3.5z"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'ergonomia_reba' || $item['module_key'] === 'ergonomia')
                                        <!-- Ver Evaluaciones de Ergonomía REBA -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.ergonomia_reba', $item['id']) }}'" title="Ergonomía REBA (Ver Evaluaciones)" aria-label="Ver Evaluaciones de Ergonomía REBA">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="5" r="3" />
                                                <path d="M6.5 9a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1" />
                                                <path d="M17.5 9a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1" />
                                                <path d="M9 11v8a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2v-8" />
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'ergonomia_rosa' || $item['module_key'] === 'rosa')
                                        <!-- Ver Evaluaciones de Ergonomía ROSA -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.ergonomia_rosa', $item['id']) }}'" title="Ergonomía ROSA (Ver Evaluaciones)" aria-label="Ver Evaluaciones de Ergonomía ROSA">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="20" height="14" x="2" y="3" rx="2"/>
                                                <line x1="8" x2="16" y1="21" y2="21"/>
                                                <line x1="12" x2="12" y1="17" y2="21"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'gases' || $item['module_key'] === 'gas')
                                        <!-- Ver Mediciones de Gases -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.gases', $item['id']) }}'" title="Monitoreo de Gases (Ver Mediciones)" aria-label="Ver Mediciones de Gases">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 3.5z"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'inspeccion_fotografica' || $item['module_key'] === 'fotografica')
                                        <!-- Ver Inspección Fotográfica -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.photographic_inspection', $item['id']) }}'" title="Inspección Fotográfica (Ver Puntos)" aria-label="Ver Puntos de Inspección">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                                                <circle cx="12" cy="13" r="3"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'particulas' || $item['module_key'] === 'particles')
                                        <!-- Ver Partículas Ocupacionales -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.particulas', $item['id']) }}'" title="Partículas Ocupacionales (Ver Mediciones)" aria-label="Ver Mediciones de Partículas">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="2.5"/>
                                                <circle cx="6" cy="7" r="1.5"/>
                                                <circle cx="18" cy="8" r="1.5"/>
                                                <circle cx="6" cy="17" r="1.5"/>
                                                <circle cx="17" cy="16" r="1.5"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'particulas_ambientales' || $item['module_key'] === 'particulas_amb')
                                        <!-- Ver Partículas Ambientales -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.particulas_ambientales', $item['id']) }}'" title="Partículas Ambientales (Ver Mediciones)" aria-label="Ver Mediciones de Partículas Ambientales">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'vibracion' || $item['module_key'] === 'vibraciones' || $item['module_key'] === 'vibration')
                                        <!-- Ver Monitoreo de Vibración Ocupacional -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.vibracion', $item['id']) }}'" title="Monitoreo de Vibración (Ver Mediciones)" aria-label="Ver Mediciones de Vibración">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 12h3l2 4 4-8 4 8 3-5 2 1h4"/>
                                            </svg>
                                        </button>
                                    @elseif($item['module_key'] === 'contaminantes_quimicos' || $item['module_key'] === 'quimicos' || $item['module_key'] === 'contaminante_quimico')
                                        <!-- Ver Monitoreo de Contaminantes Químicos -->
                                        <button type="button" class="btn-admin-icon-action theme-cyan" onclick="window.location.href='{{ route('modules.contaminantes_quimicos', $item['id']) }}'" title="Monitoreo de Contaminantes Químicos (Ver Mediciones)" aria-label="Ver Mediciones de Contaminantes Químicos">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M10 2v7.31L4.89 20a2 2 0 0 0 1.77 3h14.68a2 2 0 0 0 1.77-3L14 9.31V2"/>
                                                <path d="M8.5 2h7"/>
                                                <path d="M7 16h10"/>
                                            </svg>
                                        </button>
                                    @endif

                                    <!-- Editar Módulo -->
                                    <button type="button" class="btn-admin-icon-action theme-amber" onclick='openEditModuleModal(@json($item))' title="Editar Módulo" aria-label="Editar">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                            <path d="m15 5 4 4"/>
                                        </svg>
                                    </button>

                                    <!-- Eliminar Módulo -->
                                    <button type="button" class="btn-admin-icon-action theme-danger" onclick="confirmDeleteModule('{{ $item['id'] }}', '{{ addslashes($item['module_name']) }}')" title="Eliminar Módulo" aria-label="Eliminar">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            <line x1="10" y1="11" x2="10" y2="17"/>
                                            <line x1="14" y1="11" x2="14" y2="17"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="emptyTableRow">
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 36px;">
                                No se encontraron módulos registrados en el sistema.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noResultsSearchRow" style="display: none;">
                        <td colspan="6" style="text-align: center; color: #64748b; padding: 36px;">
                            No se encontraron módulos que coincidan con la búsqueda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar (10 visibles por página) -->
        <div class="modules-pagination-container" id="modulesPaginationBar">
            <div class="modules-pagination-info" id="modulesPaginationInfo">
                Mostrando <strong id="modPageStart">1</strong> a <strong id="modPageEnd">10</strong> de <strong id="modPageTotal">{{ count($modulesData) }}</strong> módulos
            </div>
            <div class="modules-pagination-controls" id="modulesPaginationControls">
                <!-- Botones generados dinámicamente -->
            </div>
        </div>
    </div>

    <!-- ==========================================================================
         MODAL 1: NUEVO MÓDULO (2 COLUMNAS: EQUIPOS EN CARDS CON IMÁGENES)
         ========================================================================== -->
    <div class="modal-backdrop-custom" id="createModuleModal" role="dialog" aria-modal="true" aria-labelledby="createModuleModalTitle">
        <div class="modal-dialog-modules">
            <div class="modal-header-custom">
                <div class="modal-header-title">
                    <h2 id="createModuleModalTitle">Nuevo Módulo</h2>
                    <p>Registra los parámetros de monitoreo ambiental y asigna el equipo y personal técnico.</p>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeCreateModuleModal()" aria-label="Cerrar modal">✕</button>
            </div>

            <form action="{{ route('modules.store') }}" method="POST" id="createModuleForm" onsubmit="return validateModuleSubmit('create')">
                @csrf
                <div class="modal-body-custom">
                    <div class="modal-two-columns-layout">
                        <!-- COLUMNA 1 (IZQUIERDA) -->
                        <div class="modal-col-left">
                            <!-- 1. PROYECTO ASIGNADO -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_module_project_id">
                                    Proyecto Asignado <span class="req">*</span>
                                </label>
                                <select name="project_id" id="create_module_project_id" class="custom-form-select" required>
                                    <option value="">-- Seleccionar Proyecto --</option>
                                    @foreach($projectsList as $prj)
                                        <option value="{{ $prj->id }}">
                                            {{ $prj->name }} @if(!empty($prj->code)) ({{ $prj->code }}) @endif @if(!empty($prj->company)) — {{ $prj->company->name }} @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 2. TIPO DE MÓDULO -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_module_key">
                                    Tipo de Módulo <span class="req">*</span>
                                </label>
                                <select name="key" id="create_module_key" class="custom-form-select" required onchange="onCreateModuleIdentityChange()">
                                    <option value="">-- Seleccionar Tipo de Módulo --</option>
                                    <option value="dosimetria">Dosimetría</option>
                                    <option value="ergonomia_reba">Ergonomía REBA</option>
                                    <option value="ergonomia_rosa">Ergonomía ROSA</option>
                                    <option value="carga_fuego">Carga de Fuego (Unificada)</option>
                                    <option value="estres_calor">Estrés Térmico (Calor)</option>
                                    <option value="estres_frio">Estrés Térmico (Frío)</option>
                                    <option value="gases">Gases</option>
                                    <option value="iluminacion">Iluminación</option>
                                    <option value="inspeccion_fotografica">Inspección Fotográfica</option>
                                    <option value="opacidad">Opacidad</option>
                                    <option value="particulas">Partículas Ocupacionales</option>
                                    <option value="particulas_ambientales">Partículas Ambientales</option>
                                    <option value="ruido_ambiental">Ruido Ambiental</option>
                                    <option value="ruido">Ruido Ocupacional</option>
                                    <option value="ventilacion">Ventilación</option>
                                    <option value="vibracion">Vibración</option>
                                    <option value="contaminantes_quimicos">Contaminantes Químicos</option>
                                </select>
                                <div id="create_duplicate_module_warning" style="display: none; margin-top: 8px; padding: 10px 12px; border-radius: 10px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 12px;">
                                    <div style="font-weight: 700; margin-bottom: 4px;">Ya existe un módulo de este tipo en el proyecto seleccionado.</div>
                                    <label style="display: flex; align-items: flex-start; gap: 6px; cursor: pointer; font-weight: 600;">
                                        <input type="checkbox" name="confirm_duplicate" id="create_confirm_duplicate" value="1" style="margin-top: 2px;">
                                        <span>Confirmar creación de módulo adicional (especifica el área o sector en la descripción).</span>
                                    </label>
                                </div>
                            </div>

                            <!-- 2. DESCRIPCIÓN -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="create_module_description">
                                    Descripción
                                </label>
                                <textarea 
                                    name="description" 
                                    id="create_module_description" 
                                    class="custom-form-input" 
                                    rows="3" 
                                    placeholder="Describe los alcances del monitoreo, área de muestreo o especificaciones técnicas..."
                                ></textarea>
                            </div>

                            <!-- 3. PERSONAL DE CAMPO ASIGNADO (MÚLTIPLE) -->
                            <div class="form-field-group">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <label class="form-field-label" style="margin-bottom: 0;">
                                        Personal de Campo Asignado
                                    </label>
                                    <span style="font-size: 11px; color: #64748b; font-weight: 600;">(Múltiple selección)</span>
                                </div>
                                <div class="staff-multiselect-scroll" id="create_staff_container">
                                    @forelse($staffList as $stf)
                                        <label class="staff-checkbox-item" for="create_stf_{{ $stf->id }}">
                                            <input 
                                                type="checkbox" 
                                                name="field_staff_ids[]" 
                                                id="create_stf_{{ $stf->id }}" 
                                                value="{{ $stf->id }}" 
                                                class="staff-multi-check"
                                                onchange="toggleStaffCardSelection(this)"
                                            >
                                            <div class="client-initial-box {{ $stf->role_theme ?? 'cyan' }}" style="width: 28px; height: 28px; font-size: 11px; border-radius: 8px; flex-shrink: 0;">
                                                {{ strtoupper(substr($stf->name, 0, 1)) }}
                                            </div>
                                            <div class="staff-item-info">
                                                <div class="staff-item-name">{{ $stf->name }}</div>
                                                <div class="staff-item-role">
                                                    {{ $stf->position ?? 'Técnico de Campo' }}
                                                    @if(!empty($stf->email))
                                                        <span style="display: block; font-size: 10.5px; opacity: 0.8; font-weight: 500;">{{ $stf->email }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </label>
                                    @empty
                                        <div style="font-size: 12px; color: #94a3b8; text-align: center; padding: 12px;">
                                            No hay personal registrado aún.
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            <!-- 4. TOTAL DE PUNTOS DE MUESTREO -->
                            <div class="form-field-group" style="margin-bottom: 0;">
                                <label class="form-field-label" for="create_points_total">
                                    Total de Puntos de Muestreo <span class="req">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    name="points_total" 
                                    id="create_points_total" 
                                    class="custom-form-input" 
                                    value="" 
                                    min="1" 
                                    placeholder="Ej. 10" 
                                    required
                                >
                            </div>
                        </div>

                        <!-- COLUMNA 2 (DERECHA: EQUIPOS DE MEDICIÓN EN FORMA DE CARDS) -->
                        <div class="modal-col-right">
                            <div class="eq-header-row" style="flex-wrap: wrap; gap: 6px;">
                                <label class="form-field-label" style="margin-bottom: 0;">
                                    Equipos de Medición <span class="req">*</span>
                                </label>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <label style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #475569; font-weight: 600; cursor: pointer;">
                                        <input type="checkbox" id="create_show_all_eq" onchange="applyEquipmentFilter('create')">
                                        <span>Mostrar todos</span>
                                    </label>
                                    <span class="badge-count-pill" id="create_eq_count_pill">{{ count($equipmentList) }} equipos</span>
                                </div>
                            </div>

                            <!-- Buscador rápido de equipos -->
                            <div class="eq-search-box">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="eq-search-icon">
                                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                                <input 
                                    type="text" 
                                    id="create_eq_search_input"
                                    class="eq-search-input" 
                                    placeholder="Buscar equipo por nombre, modelo o serie..." 
                                    onkeyup="applyEquipmentFilter('create')"
                                >
                            </div>

                            <!-- Contenedor scrollable de Cards de Equipos -->
                            <div class="eq-cards-scroll-box" id="create_eq_cards_container">
                                @foreach($equipmentList as $eq)
                                    @php
                                        $eqCalibrationText = $eq->name . ($eq->model ? ' (' . $eq->model . ')' : '') . ($eq->serial_number ? ' - S/N: ' . $eq->serial_number : '');
                                        $hasImg = !empty($eq->image) && file_exists(public_path($eq->image));
                                        $isBlocked = !empty($eq->is_blocked);
                                        $calStatus = $eq->calibration_status ?? 'sin_calibrar';
                                        $calLabel = $eq->calibration_label ?? 'Sin calibrar';
                                        $calColor = match($calStatus) {
                                            'vigente' => 'background:#dcfce7;color:#166534;',
                                            'por_vencer' => 'background:#fef3c7;color:#92400e;',
                                            'vencido' => 'background:#fee2e2;color:#991b1b;',
                                            default => 'background:#f1f5f9;color:#475569;',
                                        };
                                        $opStatus = $eq->status ?? 'Operativo';
                                        $opColor = $isBlocked ? 'background:#fee2e2;color:#991b1b;' : 'background:#ecfdf5;color:#047857;';
                                    @endphp
                                    <div 
                                        class="equipment-item-card {{ $isBlocked ? 'eq-card-blocked' : '' }}" 
                                        data-eq-id="{{ $eq->id }}"
                                        data-eq-text="{{ $eqCalibrationText }}"
                                        data-compatible="{{ implode(',', $eq->compatible_keys ?? ['*']) }}"
                                        data-status="{{ $opStatus }}"
                                        data-blocked="{{ $isBlocked ? '1' : '0' }}"
                                        data-cal-status="{{ $calStatus }}"
                                        data-cal-label="{{ $calLabel }}"
                                        data-search="{{ strtolower($eq->name . ' ' . $eq->brand . ' ' . $eq->model . ' ' . $eq->serial_number) }}"
                                        style="{{ $isBlocked ? 'opacity:0.55;cursor:not-allowed;' : '' }}"
                                        onclick="selectEquipmentCard(this, '{{ $eq->id }}', '{{ addslashes($eqCalibrationText) }}', 'create')"
                                    >
                                        <div class="eq-card-img-box">
                                            @if($hasImg)
                                                <img src="{{ asset($eq->image) }}" alt="{{ $eq->name }}">
                                            @else
                                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 9 6 6"/><path d="m15 9-6 6"/>
                                                </svg>
                                            @endif
                                        </div>
                                        <div class="eq-card-info">
                                            <div class="eq-card-name">{{ $eq->name }}</div>
                                            <div class="eq-card-meta" style="flex-wrap: wrap; gap: 4px;">
                                                @if(!empty($eq->model))
                                                    <span>Mod: {{ $eq->model }}</span>
                                                @endif
                                                @if(!empty($eq->serial_number))
                                                    <span class="eq-card-sn-badge">S/N: {{ $eq->serial_number }}</span>
                                                @endif
                                                <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;{{ $opColor }}">{{ $opStatus }}</span>
                                                <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;{{ $calColor }}">Calib: {{ $calLabel }}</span>
                                            </div>
                                        </div>
                                        <div class="eq-card-radio-indicator">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Alerta de calibración pendiente/vencida y validación -->
                            <div id="create_eq_calib_warning" style="display: none; margin-top: 6px; padding: 8px 10px; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 11.5px; font-weight: 600;"></div>
                            <input type="hidden" name="equipment_id" id="create_equipment_id" required>
                            <input type="hidden" name="calibration_equipment" id="create_calibration_equipment" required>
                            <div id="create_eq_validation_msg" style="display: none; color: #ef4444; font-size: 11.5px; font-weight: 600; padding: 4px 6px;">
                                Por favor selecciona un equipo de medición operativo.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer-custom">
                    <button type="button" class="btn-subtle-link" onclick="closeCreateModuleModal()">Cancelar</button>
                    <button type="submit" class="btn-primary-hero-action">Guardar Módulo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==========================================================================
         MODAL 2: EDITAR MÓDULO (2 COLUMNAS: EQUIPOS EN CARDS CON IMÁGENES)
         ========================================================================== -->
    <div class="modal-backdrop-custom" id="editModuleModal" role="dialog" aria-modal="true" aria-labelledby="editModuleModalTitle">
        <div class="modal-dialog-modules">
            <div class="modal-header-custom">
                <div class="modal-header-title">
                    <h2 id="editModuleModalTitle">Editar Módulo</h2>
                    <p>Actualiza la información del monitoreo, personal técnico o equipo asignado.</p>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeEditModuleModal()" aria-label="Cerrar modal">✕</button>
            </div>

            <form action="" method="POST" id="editModuleForm" onsubmit="return validateModuleSubmit('edit')">
                @csrf
                @method('PUT')
                <div class="modal-body-custom">
                    <div class="modal-two-columns-layout">
                        <!-- COLUMNA 1 (IZQUIERDA) -->
                        <div class="modal-col-left">
                            <!-- 1. PROYECTO ASIGNADO -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_module_project_id">
                                    Proyecto Asignado <span class="req">*</span>
                                </label>
                                <select name="project_id" id="edit_module_project_id" class="custom-form-select" required>
                                    <option value="">-- Seleccionar Proyecto --</option>
                                    @foreach($projectsList as $prj)
                                        <option value="{{ $prj->id }}">
                                            {{ $prj->name }} @if(!empty($prj->code)) ({{ $prj->code }}) @endif @if(!empty($prj->company)) — {{ $prj->company->name }} @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 2. TIPO DE MÓDULO -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_module_key">
                                    Tipo de Módulo <span class="req">*</span>
                                </label>
                                <select name="key" id="edit_module_key" class="custom-form-select" required onchange="applyEquipmentFilter('edit')">
                                    <option value="dosimetria">Dosimetría</option>
                                    <option value="ergonomia_reba">Ergonomía REBA</option>
                                    <option value="ergonomia_rosa">Ergonomía ROSA</option>
                                    <option value="carga_fuego">Carga de Fuego (Unificada)</option>
                                    <option value="carga_fuego_actividad">Carga de Fuego (Actividad legacy)</option>
                                    <option value="carga_fuego_peso">Carga de Fuego (Peso legacy)</option>
                                    <option value="estres_calor">Estrés Térmico (Calor)</option>
                                    <option value="estres_frio">Estrés Térmico (Frío)</option>
                                    <option value="gases">Gases</option>
                                    <option value="iluminacion">Iluminación</option>
                                    <option value="inspeccion_fotografica">Inspección Fotográfica</option>
                                    <option value="opacidad">Opacidad</option>
                                    <option value="particulas">Partículas Ocupacionales</option>
                                    <option value="particulas_ambientales">Partículas Ambientales</option>
                                    <option value="ruido_ambiental">Ruido Ambiental</option>
                                    <option value="ruido">Ruido Ocupacional</option>
                                    <option value="ventilacion">Ventilación</option>
                                    <option value="vibracion">Vibración</option>
                                    <option value="contaminantes_quimicos">Contaminantes Químicos</option>
                                </select>
                            </div>

                            <!-- 2. DESCRIPCIÓN -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="edit_module_description">
                                    Descripción
                                </label>
                                <textarea 
                                    name="description" 
                                    id="edit_module_description" 
                                    class="custom-form-input" 
                                    rows="3" 
                                    placeholder="Describe los alcances del monitoreo, área de muestreo o especificaciones técnicas..."
                                ></textarea>
                            </div>

                            <!-- 3. PERSONAL DE CAMPO ASIGNADO (MÚLTIPLE) -->
                            <div class="form-field-group">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <label class="form-field-label" style="margin-bottom: 0;">
                                        Personal de Campo Asignado
                                    </label>
                                    <span style="font-size: 11px; color: #64748b; font-weight: 600;">(Múltiple selección)</span>
                                </div>
                                <div class="staff-multiselect-scroll" id="edit_staff_container">
                                    @forelse($staffList as $stf)
                                        <label class="staff-checkbox-item" for="edit_stf_{{ $stf->id }}">
                                            <input 
                                                type="checkbox" 
                                                name="field_staff_ids[]" 
                                                id="edit_stf_{{ $stf->id }}" 
                                                value="{{ $stf->id }}" 
                                                class="staff-multi-check"
                                                onchange="toggleStaffCardSelection(this)"
                                            >
                                            <div class="client-initial-box {{ $stf->role_theme ?? 'cyan' }}" style="width: 28px; height: 28px; font-size: 11px; border-radius: 8px; flex-shrink: 0;">
                                                {{ strtoupper(substr($stf->name, 0, 1)) }}
                                            </div>
                                            <div class="staff-item-info">
                                                <div class="staff-item-name">{{ $stf->name }}</div>
                                                <div class="staff-item-role">
                                                    {{ $stf->position ?? 'Técnico de Campo' }}
                                                    @if(!empty($stf->email))
                                                        <span style="display: block; font-size: 10.5px; opacity: 0.8; font-weight: 500;">{{ $stf->email }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </label>
                                    @empty
                                        <div style="font-size: 12px; color: #94a3b8; text-align: center; padding: 12px;">
                                            No hay personal registrado aún.
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            <!-- 4. TOTAL DE PUNTOS DE MUESTREO -->
                            <div class="form-field-group" style="margin-bottom: 0;">
                                <label class="form-field-label" for="edit_points_total">
                                    Total de Puntos de Muestreo <span class="req">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    name="points_total" 
                                    id="edit_points_total" 
                                    class="custom-form-input" 
                                    min="1" 
                                    required
                                >
                            </div>
                        </div>

                        <!-- COLUMNA 2 (DERECHA: EQUIPOS DE MEDICIÓN EN FORMA DE CARDS) -->
                        <div class="modal-col-right">
                            <div class="eq-header-row" style="flex-wrap: wrap; gap: 6px;">
                                <label class="form-field-label" style="margin-bottom: 0;">
                                    Equipos de Medición <span class="req">*</span>
                                </label>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <label style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #475569; font-weight: 600; cursor: pointer;">
                                        <input type="checkbox" id="edit_show_all_eq" onchange="applyEquipmentFilter('edit')">
                                        <span>Mostrar todos</span>
                                    </label>
                                    <span class="badge-count-pill" id="edit_eq_count_pill">{{ count($equipmentList) }} equipos</span>
                                </div>
                            </div>

                            <!-- Buscador rápido de equipos -->
                            <div class="eq-search-box">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="eq-search-icon">
                                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                                <input 
                                    type="text" 
                                    id="edit_eq_search_input"
                                    class="eq-search-input" 
                                    placeholder="Buscar equipo por nombre, modelo o serie..." 
                                    onkeyup="applyEquipmentFilter('edit')"
                                >
                            </div>

                            <!-- Contenedor scrollable de Cards de Equipos -->
                            <div class="eq-cards-scroll-box" id="edit_eq_cards_container">
                                @foreach($equipmentList as $eq)
                                    @php
                                        $eqCalibrationText = $eq->name . ($eq->model ? ' (' . $eq->model . ')' : '') . ($eq->serial_number ? ' - S/N: ' . $eq->serial_number : '');
                                        $hasImg = !empty($eq->image) && file_exists(public_path($eq->image));
                                        $isBlocked = !empty($eq->is_blocked);
                                        $calStatus = $eq->calibration_status ?? 'sin_calibrar';
                                        $calLabel = $eq->calibration_label ?? 'Sin calibrar';
                                        $calColor = match($calStatus) {
                                            'vigente' => 'background:#dcfce7;color:#166534;',
                                            'por_vencer' => 'background:#fef3c7;color:#92400e;',
                                            'vencido' => 'background:#fee2e2;color:#991b1b;',
                                            default => 'background:#f1f5f9;color:#475569;',
                                        };
                                        $opStatus = $eq->status ?? 'Operativo';
                                        $opColor = $isBlocked ? 'background:#fee2e2;color:#991b1b;' : 'background:#ecfdf5;color:#047857;';
                                    @endphp
                                    <div 
                                        class="equipment-item-card {{ $isBlocked ? 'eq-card-blocked' : '' }}" 
                                        data-eq-id="{{ $eq->id }}"
                                        data-eq-text="{{ $eqCalibrationText }}"
                                        data-compatible="{{ implode(',', $eq->compatible_keys ?? ['*']) }}"
                                        data-status="{{ $opStatus }}"
                                        data-blocked="{{ $isBlocked ? '1' : '0' }}"
                                        data-cal-status="{{ $calStatus }}"
                                        data-cal-label="{{ $calLabel }}"
                                        data-search="{{ strtolower($eq->name . ' ' . $eq->brand . ' ' . $eq->model . ' ' . $eq->serial_number) }}"
                                        style="{{ $isBlocked ? 'opacity:0.55;cursor:not-allowed;' : '' }}"
                                        onclick="selectEquipmentCard(this, '{{ $eq->id }}', '{{ addslashes($eqCalibrationText) }}', 'edit')"
                                    >
                                        <div class="eq-card-img-box">
                                            @if($hasImg)
                                                <img src="{{ asset($eq->image) }}" alt="{{ $eq->name }}">
                                            @else
                                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 9 6 6"/><path d="m15 9-6 6"/>
                                                </svg>
                                            @endif
                                        </div>
                                        <div class="eq-card-info">
                                            <div class="eq-card-name">{{ $eq->name }}</div>
                                            <div class="eq-card-meta" style="flex-wrap: wrap; gap: 4px;">
                                                @if(!empty($eq->model))
                                                    <span>Mod: {{ $eq->model }}</span>
                                                @endif
                                                @if(!empty($eq->serial_number))
                                                    <span class="eq-card-sn-badge">S/N: {{ $eq->serial_number }}</span>
                                                @endif
                                                <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;{{ $opColor }}">{{ $opStatus }}</span>
                                                <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;{{ $calColor }}">Calib: {{ $calLabel }}</span>
                                            </div>
                                        </div>
                                        <div class="eq-card-radio-indicator">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div id="edit_eq_calib_warning" style="display: none; margin-top: 6px; padding: 8px 10px; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 11.5px; font-weight: 600;"></div>
                            <!-- Hidden inputs para enviar el equipo seleccionado -->
                            <input type="hidden" name="equipment_id" id="edit_equipment_id" required>
                            <input type="hidden" name="calibration_equipment" id="edit_calibration_equipment" required>
                            <div id="edit_eq_validation_msg" style="display: none; color: #ef4444; font-size: 11.5px; font-weight: 600; padding: 4px 6px;">
                                Por favor selecciona un equipo de medición operativo.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer-custom">
                    <button type="button" class="btn-subtle-link" onclick="closeEditModuleModal()">Cancelar</button>
                    <button type="submit" class="btn-primary-hero-action">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Delete Form -->
    <form id="deleteModuleForm" action="" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>
@endsection

@push('scripts')
<script>
    window.EXISTING_MODULE_KEYS = @json(collect($modulesData)->map(fn($m) => ['project_id' => (string) $m['project_id'], 'key' => $m['module_key']])->values());

    /* Selection Logic for Equipment Cards */
    function selectEquipmentCard(cardElement, eqId, eqText, modalType) {
        const isBlocked = cardElement.getAttribute('data-blocked') === '1';
        if (isBlocked) {
            const st = cardElement.getAttribute('data-status') || 'No disponible';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Equipo no disponible',
                    text: `Este equipo está marcado como "${st}" y no puede asignarse a un monitoreo.`,
                    icon: 'error',
                    confirmButtonText: 'Entendido',
                });
            } else {
                alert(`Este equipo está "${st}" y no puede asignarse.`);
            }
            return;
        }

        const containerId = modalType === 'edit' ? 'edit_eq_cards_container' : 'create_eq_cards_container';
        const inputId = modalType === 'edit' ? 'edit_equipment_id' : 'create_equipment_id';
        const inputTextId = modalType === 'edit' ? 'edit_calibration_equipment' : 'create_calibration_equipment';
        const valMsgId = modalType === 'edit' ? 'edit_eq_validation_msg' : 'create_eq_validation_msg';
        const warnBoxId = modalType === 'edit' ? 'edit_eq_calib_warning' : 'create_eq_calib_warning';

        // Deseleccionar previas
        document.querySelectorAll(`#${containerId} .equipment-item-card`).forEach(c => c.classList.remove('selected'));

        // Seleccionar actual
        cardElement.classList.add('selected');

        const idField = document.getElementById(inputId);
        if (idField) idField.value = eqId;

        const textField = document.getElementById(inputTextId);
        if (textField) textField.value = eqText;

        const valMsg = document.getElementById(valMsgId);
        if (valMsg) valMsg.style.display = 'none';

        const calStatus = cardElement.getAttribute('data-cal-status') || 'sin_calibrar';
        const calLabel = cardElement.getAttribute('data-cal-label') || 'Sin calibrar';
        const warnBox = document.getElementById(warnBoxId);
        if (warnBox) {
            if (calStatus === 'sin_calibrar' || calStatus === 'vencido') {
                warnBox.style.display = 'block';
                warnBox.textContent = `Advertencia de calibración: El equipo seleccionado figura como "${calLabel}". Verifica su certificado antes del monitoreo.`;
            } else {
                warnBox.style.display = 'none';
                warnBox.textContent = '';
            }
        }
    }

    function applyEquipmentFilter(modalType) {
        const prefix = modalType === 'edit' ? 'edit' : 'create';
        const containerId = `${prefix}_eq_cards_container`;
        const searchTerm = (document.getElementById(`${prefix}_eq_search_input`)?.value || '').trim().toLowerCase();
        const modKey = (document.getElementById(`${prefix}_module_key`)?.value || '').trim().toLowerCase();
        const showAll = document.getElementById(`${prefix}_show_all_eq`)?.checked || false;

        const cards = document.querySelectorAll(`#${containerId} .equipment-item-card`);
        let visibleCount = 0;

        cards.forEach(card => {
            const search = card.getAttribute('data-search') || '';
            const compat = (card.getAttribute('data-compatible') || '*').split(',');
            const isSelected = card.classList.contains('selected');

            const matchesText = !searchTerm || search.includes(searchTerm);
            const matchesModule = showAll || !modKey || compat.includes('*') || compat.includes(modKey) || isSelected;

            const show = matchesText && matchesModule;
            card.style.display = show ? 'flex' : 'none';
            if (show) visibleCount++;
        });

        const countPill = document.getElementById(`${prefix}_eq_count_pill`);
        if (countPill) countPill.textContent = `${visibleCount} equipos`;
    }

    function onCreateModuleIdentityChange() {
        applyEquipmentFilter('create');
        const projId = (document.getElementById('create_module_project_id')?.value || '').trim();
        const modKey = (document.getElementById('create_module_key')?.value || '').trim();
        const warnBox = document.getElementById('create_duplicate_module_warning');
        const dupCheck = document.getElementById('create_confirm_duplicate');

        const isDup = projId && modKey && (window.EXISTING_MODULE_KEYS || []).some(
            item => String(item.project_id) === String(projId) && String(item.key) === String(modKey)
        );
        if (warnBox) warnBox.style.display = isDup ? 'block' : 'none';
        if (dupCheck && !isDup) dupCheck.checked = false;
    }

    function filterEquipmentCards(inputElement, containerId) {
        const modalType = containerId.startsWith('edit') ? 'edit' : 'create';
        applyEquipmentFilter(modalType);
    }

    function toggleStaffCardSelection(checkbox) {
        const label = checkbox.closest('.staff-checkbox-item');
        if (label) {
            if (checkbox.checked) {
                label.classList.add('checked');
            } else {
                label.classList.remove('checked');
            }
        }
    }

    function validateModuleSubmit(modalType) {
        const inputId = modalType === 'edit' ? 'edit_equipment_id' : 'create_equipment_id';
        const inputTextId = modalType === 'edit' ? 'edit_calibration_equipment' : 'create_calibration_equipment';
        const valMsgId = modalType === 'edit' ? 'edit_eq_validation_msg' : 'create_eq_validation_msg';

        const eqId = document.getElementById(inputId)?.value;
        const eqText = document.getElementById(inputTextId)?.value;

        if (!eqId && !eqText) {
            const valMsg = document.getElementById(valMsgId);
            if (valMsg) valMsg.style.display = 'block';
            return false;
        }

        if (modalType === 'create') {
            const dupBox = document.getElementById('create_duplicate_module_warning');
            const dupCheck = document.getElementById('create_confirm_duplicate');
            const descVal = (document.getElementById('create_module_description')?.value || '').trim();
            if (dupBox && dupBox.style.display !== 'none') {
                if (!dupCheck || !dupCheck.checked) {
                    alert('Este tipo de módulo ya existe en el proyecto. Marca la confirmación de módulo adicional para continuar.');
                    return false;
                }
                if (!descVal) {
                    alert('Especifica el área o sector diferenciador en la descripción para este módulo adicional.');
                    document.getElementById('create_module_description')?.focus();
                    return false;
                }
            }
        }
        return true;
    }

    /* Modal Controls */
    function openCreateModuleModal() {
        const modal = document.getElementById('createModuleModal');
        if (modal) {
            // Reset project select (preselect active project if filtered)
            const prjSelect = document.getElementById('create_module_project_id');
            const defaultProjectId = '{{ (!empty($selectedProjectId) && $selectedProjectId !== "todos") ? $selectedProjectId : "" }}';
            if (prjSelect) {
                prjSelect.value = defaultProjectId;
            }
            const warnBox = document.getElementById('create_eq_calib_warning');
            if (warnBox) { warnBox.style.display = 'none'; warnBox.textContent = ''; }
            const searchIn = document.getElementById('create_eq_search_input');
            if (searchIn) searchIn.value = '';
            const showAllCb = document.getElementById('create_show_all_eq');
            if (showAllCb) showAllCb.checked = false;

            // Reset staff checkboxes
            document.querySelectorAll('#create_staff_container .staff-checkbox-item').forEach(label => {
                const check = label.querySelector('.staff-multi-check');
                if (check) check.checked = false;
                label.classList.remove('checked');
            });

            // Reset equipment cards
            document.querySelectorAll('#create_eq_cards_container .equipment-item-card').forEach(c => c.classList.remove('selected'));
            const eqId = document.getElementById('create_equipment_id');
            if (eqId) eqId.value = '';
            const calEq = document.getElementById('create_calibration_equipment');
            if (calEq) calEq.value = '';
            const valMsg = document.getElementById('create_eq_validation_msg');
            if (valMsg) valMsg.style.display = 'none';

            // Dejar puntos vacío para que el usuario defina el alcance real del módulo
            const ptsInput = document.getElementById('create_points_total');
            if (ptsInput) ptsInput.value = '';

            onCreateModuleIdentityChange();

            modal.classList.add('open');
            setTimeout(() => {
                const select = document.getElementById('create_module_key');
                if (select) select.focus();
            }, 100);
        }
    }

    function closeCreateModuleModal() {
        const modal = document.getElementById('createModuleModal');
        if (modal) modal.classList.remove('open');
    }

    function openEditModuleModal(item) {
        const form = document.getElementById('editModuleForm');
        if (!form) return;

        form.action = `/modulos/${item.id}`;

        // 0. Proyecto Asignado
        const projectSelect = document.getElementById('edit_module_project_id');
        if (projectSelect) projectSelect.value = item.project_id || '';

        // 1. Tipo de módulo
        const keySelect = document.getElementById('edit_module_key');
        if (keySelect) keySelect.value = item.module_key || 'iluminacion';

        // 2. Descripción
        const descInput = document.getElementById('edit_module_description');
        if (descInput) descInput.value = item.description && item.description !== 'Sin descripción registrada.' ? item.description : '';

        // 3. Personal de Campo (Checkboxes múltiples)
        const staffIds = Array.isArray(item.field_staff_ids) 
            ? item.field_staff_ids.map(Number) 
            : (item.field_staff_id ? [Number(item.field_staff_id)] : []);

        document.querySelectorAll('#edit_staff_container .staff-checkbox-item').forEach(label => {
            const check = label.querySelector('.staff-multi-check');
            if (check) {
                const sid = Number(check.value);
                check.checked = staffIds.includes(sid);
                if (check.checked) {
                    label.classList.add('checked');
                } else {
                    label.classList.remove('checked');
                }
            }
        });

        // 4. Puntos de muestreo (default 1)
        const ptsInput = document.getElementById('edit_points_total');
        if (ptsInput) ptsInput.value = item.points_total || 1;

        // 5. Equipo de Medición (Cards)
        document.querySelectorAll('#edit_eq_cards_container .equipment-item-card').forEach(c => c.classList.remove('selected'));
        
        let targetCard = null;
        if (item.equipment_id) {
            targetCard = document.querySelector(`#edit_eq_cards_container .equipment-item-card[data-eq-id="${item.equipment_id}"]`);
        }
        if (!targetCard && item.equipment) {
            const cleanEq = item.equipment.toLowerCase();
            const cards = document.querySelectorAll('#edit_eq_cards_container .equipment-item-card');
            for (let c of cards) {
                const txt = (c.getAttribute('data-eq-text') || '').toLowerCase();
                if (txt.includes(cleanEq) || cleanEq.includes(txt)) {
                    targetCard = c;
                    break;
                }
            }
        }

        const editEqId = document.getElementById('edit_equipment_id');
        const editCalEq = document.getElementById('edit_calibration_equipment');
        const valMsg = document.getElementById('edit_eq_validation_msg');
        if (valMsg) valMsg.style.display = 'none';

        if (targetCard) {
            targetCard.classList.add('selected');
            targetCard.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            if (editEqId) editEqId.value = targetCard.getAttribute('data-eq-id');
            if (editCalEq) editCalEq.value = targetCard.getAttribute('data-eq-text');
            const warnBox = document.getElementById('edit_eq_calib_warning');
            const cs = targetCard.getAttribute('data-cal-status');
            const cl = targetCard.getAttribute('data-cal-label');
            if (warnBox) {
                if (cs === 'sin_calibrar' || cs === 'vencido') {
                    warnBox.style.display = 'block';
                    warnBox.textContent = `Advertencia de calibración: El equipo asignado figura como "${cl}".`;
                } else {
                    warnBox.style.display = 'none';
                }
            }
        } else {
            if (editEqId) editEqId.value = item.equipment_id || '';
            if (editCalEq) editCalEq.value = item.equipment || '';
        }

        const editShowAll = document.getElementById('edit_show_all_eq');
        if (editShowAll) editShowAll.checked = false;
        const editSearch = document.getElementById('edit_eq_search_input');
        if (editSearch) editSearch.value = '';
        applyEquipmentFilter('edit');

        const modal = document.getElementById('editModuleModal');
        if (modal) modal.classList.add('open');
    }

    function closeEditModuleModal() {
        const modal = document.getElementById('editModuleModal');
        if (modal) modal.classList.remove('open');
    }

    function confirmDeleteModule(id, name) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '¿Eliminar Módulo?',
                html: `¿Estás seguro de eliminar el módulo <b>${name}</b>?<br><span style="font-size:13px;color:#64748b;">Esta acción no se puede deshacer.</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                reverseButtons: false,
                focusCancel: false,
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.getElementById('deleteModuleForm');
                    form.action = `/modulos/${id}`;
                    form.submit();
                }
            });
        } else {
            if (confirm(`¿Estás seguro de eliminar el módulo "${name}"?`)) {
                const form = document.getElementById('deleteModuleForm');
                form.action = `/modulos/${id}`;
                form.submit();
            }
        }
    }

    /* Modal Close on Outside Click and Escape */
    document.addEventListener('DOMContentLoaded', () => {
        ['createModuleModal', 'editModuleModal'].forEach(id => {
            const modal = document.getElementById(id);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) modal.classList.remove('open');
                });
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeCreateModuleModal();
                closeEditModuleModal();
            }
        });
    });

    /* ==========================================================================
       PAGINACIÓN REACTIVA (10 VISIBLES POR PÁGINA) & FILTRADO EN VIVO
       ========================================================================== */
    const MOD_PAGE_SIZE = 10;
    let currentModPage = 1;
    let currentModuleFilter = 'all';

    function normalizeSearchText(str) {
        return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function getMatchingModuleRows() {
        const searchTerm = normalizeSearchText(document.getElementById('modulesSearchInput')?.value.trim() || '');
        const rows = Array.from(document.querySelectorAll('#modulesMasterTable tbody tr.module-data-row'));

        return rows.filter(row => {
            const rowType = row.getAttribute('data-module-type') || '';
            const rowSearch = normalizeSearchText(row.getAttribute('data-search') || '');

            const matchesTag = (currentModuleFilter === 'all' || 
                rowType === currentModuleFilter || 
                ((currentModuleFilter === 'ergonomia' || currentModuleFilter === 'ergonomia_reba') && (rowType === 'ergonomia' || rowType === 'ergonomia_reba')) ||
                ((currentModuleFilter === 'ergonomia_rosa' || currentModuleFilter === 'rosa') && (rowType === 'ergonomia_rosa' || rowType === 'rosa')) ||
                (currentModuleFilter === 'ruido' && (rowType === 'ruido' || rowType === 'ruido_ocupacional')) ||
                (currentModuleFilter === 'dosimetria' && (rowType === 'dosimetria' || rowType === 'dosimetry')) ||
                (currentModuleFilter === 'carga_fuego' && (rowType === 'carga_fuego' || rowType === 'carga_fuego_actividad' || rowType === 'fuego_actividad' || rowType === 'carga_fuego_peso' || rowType === 'fuego_peso'))
            );
            const matchesSearch = (!searchTerm || rowSearch.includes(searchTerm));

            return matchesTag && matchesSearch;
        });
    }

    function updateModulesPagination() {
        const matchingRows = getMatchingModuleRows();
        const allRows = Array.from(document.querySelectorAll('#modulesMasterTable tbody tr.module-data-row'));
        const totalItems = matchingRows.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / MOD_PAGE_SIZE));

        if (currentModPage > totalPages) currentModPage = totalPages;
        if (currentModPage < 1) currentModPage = 1;

        const startIdx = (currentModPage - 1) * MOD_PAGE_SIZE;
        const endIdx = startIdx + MOD_PAGE_SIZE;

        // Ocultar todas las filas
        allRows.forEach(row => row.style.display = 'none');

        // Mostrar solo las del bloque de la página actual
        matchingRows.slice(startIdx, endIdx).forEach(row => {
            row.style.display = '';
        });

        // Control de mensajes vacío o sin resultados
        const emptyTableRow = document.getElementById('emptyTableRow');
        const emptySearchRow = document.getElementById('noResultsSearchRow');
        if (allRows.length === 0) {
            if (emptyTableRow) emptyTableRow.style.display = '';
            if (emptySearchRow) emptySearchRow.style.display = 'none';
        } else if (totalItems === 0) {
            if (emptyTableRow) emptyTableRow.style.display = 'none';
            if (emptySearchRow) emptySearchRow.style.display = '';
        } else {
            if (emptyTableRow) emptyTableRow.style.display = 'none';
            if (emptySearchRow) emptySearchRow.style.display = 'none';
        }

        // Actualizar resumen en la barra de paginación
        const startEl = document.getElementById('modPageStart');
        const endEl = document.getElementById('modPageEnd');
        const totalEl = document.getElementById('modPageTotal');

        if (startEl) startEl.textContent = totalItems === 0 ? 0 : (startIdx + 1);
        if (endEl) endEl.textContent = Math.min(endIdx, totalItems);
        if (totalEl) totalEl.textContent = totalItems;

        renderModulesPaginationControls(totalPages);
    }

    function renderModulesPaginationControls(totalPages) {
        const container = document.getElementById('modulesPaginationControls');
        if (!container) return;

        if (totalPages <= 1) {
            container.innerHTML = '';
            return;
        }

        let html = '';

        // Botón Anterior
        html += `<button type="button" class="modules-pag-btn" onclick="goToModPage(${currentModPage - 1})" ${currentModPage <= 1 ? 'disabled' : ''} aria-label="Página anterior">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        </button>`;

        // Botones de página
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentModPage - 1 && p <= currentModPage + 1)) {
                html += `<button type="button" class="modules-pag-btn ${p === currentModPage ? 'active' : ''}" onclick="goToModPage(${p})">${p}</button>`;
            } else if (p === currentModPage - 2 || p === currentModPage + 2) {
                html += `<span style="padding: 0 4px; color: #94a3b8; font-weight: 700;">...</span>`;
            }
        }

        // Botón Siguiente
        html += `<button type="button" class="modules-pag-btn" onclick="goToModPage(${currentModPage + 1})" ${currentModPage >= totalPages ? 'disabled' : ''} aria-label="Página siguiente">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
        </button>`;

        container.innerHTML = html;
    }

    function goToModPage(page) {
        currentModPage = page;
        updateModulesPagination();
        const table = document.getElementById('modulesMasterTable');
        if (table) table.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function toggleModuleFilterDropdown(e) {
        if (e) e.stopPropagation();
        const wrap = document.getElementById('moduleFilterDropdownWrap');
        const btn = document.getElementById('moduleFilterDropdownBtn');
        if (!wrap) return;
        const isOpen = wrap.classList.contains('open');
        if (isOpen) {
            wrap.classList.remove('open');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        } else {
            wrap.classList.add('open');
            if (btn) btn.setAttribute('aria-expanded', 'true');
        }
    }

    function selectCustomModuleFilter(moduleKey, labelText) {
        currentModuleFilter = moduleKey;
        const labelEl = document.getElementById('selectedModuleLabel');
        if (labelEl) labelEl.textContent = labelText;

        document.querySelectorAll('.dropdown-option-item').forEach(item => {
            if (item.getAttribute('data-value') === moduleKey) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });

        const wrap = document.getElementById('moduleFilterDropdownWrap');
        if (wrap) wrap.classList.remove('open');
        const btn = document.getElementById('moduleFilterDropdownBtn');
        if (btn) btn.setAttribute('aria-expanded', 'false');

        currentModPage = 1;
        updateModulesPagination();
    }

    // Global listener to close custom dropdown on click outside or escape key
    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('moduleFilterDropdownWrap');
        if (wrap && wrap.classList.contains('open') && !wrap.contains(e.target)) {
            wrap.classList.remove('open');
            const btn = document.getElementById('moduleFilterDropdownBtn');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const wrap = document.getElementById('moduleFilterDropdownWrap');
            if (wrap && wrap.classList.contains('open')) {
                wrap.classList.remove('open');
                const btn = document.getElementById('moduleFilterDropdownBtn');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        }
    });

    function filterModulesByTag(moduleKey, btnElement) {
        currentModuleFilter = moduleKey;
        currentModPage = 1;
        updateModulesPagination();
    }

    function searchModulesLiveTable() {
        currentModPage = 1;
        updateModulesPagination();
    }

    // Inicializar al cargar
    document.addEventListener('DOMContentLoaded', () => {
        updateModulesPagination();
    });
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(updateModulesPagination, 60);
    }
</script>

{{-- SweetAlert2 Notificaciones de Sesión (Guardar, Editar, Eliminar) --}}
@if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '¡Operación Exitosa!',
                    text: @json(session('success')),
                    icon: 'success',
                    confirmButtonText: 'Aceptar',
                    confirmButtonColor: '#00b5e2',
                    timer: 3500,
                    timerProgressBar: true,
                    borderRadius: '16px'
                });
            }
        });
    </script>
@endif

@if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Atención',
                    text: @json(session('error')),
                    icon: 'error',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#ef4444',
                    borderRadius: '16px'
                });
            }
        });
    </script>
@endif

@if($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                const errorMessages = @json($errors->all()).join('<br>');
                Swal.fire({
                    title: 'Error en el formulario',
                    html: errorMessages,
                    icon: 'error',
                    confirmButtonText: 'Revisar',
                    confirmButtonColor: '#ef4444',
                    borderRadius: '16px'
                });
            }
        });
    </script>
@endif
@endpush
