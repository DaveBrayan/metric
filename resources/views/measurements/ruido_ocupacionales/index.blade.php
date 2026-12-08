@extends('layouts.app')

@section('title', 'Monitoreo de Ruido Ocupacional — Metric v2 Pachabol')

@push('styles')
    <!-- Leaflet CSS for Maps -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    @metricStyle('ruido_ocupacionales')
@endpush

@section('content')
    {{-- 1. Encabezado y Navegación --}}
    @include('measurements.ruido_ocupacionales.partials.header-banner')

    {{-- 2. Encabezado Técnico Dual (Datos de Monitoreo & Sonómetro) --}}
    @include('measurements.ruido_ocupacionales.partials.technical-cards')

    {{-- 3. Tabla Maestra de Mediciones, Filtros y Paginación Reactiva --}}
    @include('measurements.ruido_ocupacionales.partials.table')

    {{-- ========================================================================= --}}
    {{-- MODALES DEL SISTEMA                                                       --}}
    {{-- ========================================================================= --}}
    @include('measurements.ruido_ocupacionales.modals.create-modal')
    @include('measurements.ruido_ocupacionales.modals.edit-modal')
    @include('measurements.ruido_ocupacionales.modals.map-modal')
    @include('measurements.ruido_ocupacionales.modals.photo-viewer-modal')
    @include('measurements.ruido_ocupacionales.modals.export-modal')
    @include('measurements.ruido_ocupacionales.modals.locations-modal')
    @include('measurements.ruido_ocupacionales.modals.photo-report-modal')
    @include('measurements.ruido_ocupacionales.modals.calculos-modal')

    <!-- Formulario oculto para eliminar punto de medición -->
    <form id="deleteMeasurementForm" action="" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>
@endsection

@push('scripts')
    <!-- Leaflet JS for Maps -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <!-- ExcelJS for High-Fidelity Excel Export -->
    <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
    <!-- html2canvas and jsPDF for Direct High-Fidelity PDF Generation -->
    <script src="{{ asset('js/html2canvas.min.js') }}"></script>
    <script src="{{ asset('js/jspdf.umd.min.js') }}"></script>

    <!-- Configuración inicial de datos del servidor para el cliente -->
    <script>
        window.METRIC_RUIDO_OCUPACIONAL_CONFIG = {
            moduleId: {{ $module->id }},
            csrfToken: "{{ csrf_token() }}",
            updateHeaderUrl: "{{ route('modules.ruido_ocupacional.header.update', $module->id) }}",
            savePhotoReportSettingsUrl: "{{ route('modules.ruido_ocupacional.photo-report-settings.save', $module->id) }}",
            registeredByHeader: @json($registeredByHeader),
            measurements: @json($measurements),
            photoReportSettings: @json($photoReportSettings ?? []),
            technicalHeader: {
                installationName: @json($installationName),
                startDateFormatted: @json($startDateFormatted),
                endDateFormatted: @json($endDateFormatted),
                monitoringType: @json($monitoringType),
                equipmentName: @json($equipmentName),
                equipmentBrand: @json($equipmentBrand),
                equipmentModel: @json($equipmentModel),
                equipmentSerial: @json($equipmentSerial)
            }
        };
        // Compatibilidad global directa
        window.MODULE_ID = window.METRIC_RUIDO_OCUPACIONAL_CONFIG.moduleId;
        window.CSRF_TOKEN = window.METRIC_RUIDO_OCUPACIONAL_CONFIG.csrfToken;
        const rawMeas = window.METRIC_RUIDO_OCUPACIONAL_CONFIG.measurements;
        window.ALL_MEASUREMENTS_DATA = Array.isArray(rawMeas) ? rawMeas : Object.values(rawMeas || {});
        window.METRIC_RUIDO_OCUPACIONAL_CONFIG.measurements = window.ALL_MEASUREMENTS_DATA;
        window.TECHNICAL_HEADER_DATA = window.METRIC_RUIDO_OCUPACIONAL_CONFIG.technicalHeader;
        window.PHOTO_REPORT_INITIAL_SETTINGS = window.METRIC_RUIDO_OCUPACIONAL_CONFIG.photoReportSettings;
        window.REGISTERED_BY_HEADER = window.METRIC_RUIDO_OCUPACIONAL_CONFIG.registeredByHeader;
    </script>

    {{-- Lógica de Ruido Ocupacional --}}
    @metricScript('ruido_ocupacionales')

    {{-- SweetAlert2 Notificaciones de Sesión con diseño oficial METRIC --}}
    @if(session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: '¡Guardado!',
                        text: @json(session('success')),
                        icon: 'success',
                        confirmButtonText: 'Aceptar',
                        buttonsStyling: false,
                        timer: 3500,
                        timerProgressBar: true,
                        customClass: {
                            popup: 'metric-swal-popup',
                            confirmButton: 'metric-swal-btn-confirm'
                        }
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
                        confirmButtonText: 'Aceptar',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'metric-swal-popup',
                            confirmButton: 'metric-swal-btn-danger'
                        }
                    });
                }
            });
        </script>
    @endif
@endpush


