@extends('layouts.app')

@section('title', 'Carga de Fuego Unificada — Metric v2 Pachabol')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    @metricStyle('fuego_pesos')
    <style>
        .cf-item-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 10px;
            transition: border-color .15s ease;
        }
        .cf-item-card.has-error { border-color: #fca5a5; background: #fef2f2; }
        .cf-item-card.has-warn { border-color: #fcd34d; }
        .cf-item-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }
        .cf-unit-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 8px;
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
            font-size: 11.5px;
            font-weight: 800;
            white-space: nowrap;
        }
        .cf-alert-box {
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 12px;
            line-height: 1.45;
            margin-top: 8px;
        }
        .cf-alert-red { background: #fef2f2; border: 1.5px solid #fecaca; color: #991b1b; }
        .cf-alert-amber { background: #fffbeb; border: 1.5px solid #fde68a; color: #92400e; }
        .cf-summary-box {
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
            border: 1.5px solid #fdba74;
            border-radius: 12px;
            padding: 12px;
            margin-top: 10px;
        }
    </style>
@endpush

@section('content')
    @include('measurements.carga_fuego.partials.header-banner')
    @include('measurements.carga_fuego.partials.technical-cards')
    @include('measurements.carga_fuego.partials.table')

    @include('measurements.carga_fuego.modals.create-modal')
    @include('measurements.carga_fuego.modals.edit-modal')
    @include('measurements.carga_fuego.modals.map-modal')
    @include('measurements.carga_fuego.modals.photo-viewer-modal')
    @include('measurements.carga_fuego.modals.export-modal')
    @include('measurements.carga_fuego.modals.locations-modal')
    @include('measurements.carga_fuego.modals.photo-report-modal')
    @include('measurements.carga_fuego.modals.tables-modal')

    <form id="deleteMeasurementForm" action="" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="source_table" id="delete_source_table" value="fire_weight">
    </form>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/exceljs@4.3.0/dist/exceljs.min.js"></script>
    <script src="{{ asset('js/carga_fuego.js') }}"></script>

    <script>
        window.METRIC_FIRE_LOAD_CONFIG = {
            moduleId: {{ $module->id }},
            csrfToken: "{{ csrf_token() }}",
            baseStoreUrl: "{{ route('modules.fire_load.measurements.store', $module->id) }}",
            baseUpdateUrlTemplate: "{{ url('/modulos/' . $module->id . '/carga-fuego/mediciones/__ID__') }}",
            baseDeleteUrlTemplate: "{{ url('/modulos/' . $module->id . '/carga-fuego/mediciones/__ID__') }}",
            updateHeaderUrl: "{{ route('modules.fire_load.header.update', $module->id) }}",
            savePhotoReportSettingsUrl: "{{ route('modules.fire_load.photo-report-settings.save', $module->id) }}",
            measurements: @json($measurements ?? []),
            presetCatalogs: @json($presetCatalogs ?? []),
            technicalHeader: {
                installationName: @json($installationName ?? ''),
                startDateFormatted: @json($startDateFormatted ?? ''),
                endDateFormatted: @json($endDateFormatted ?? ''),
                equipmentName: @json($equipmentName ?? ''),
                equipmentBrand: @json($equipmentBrand ?? ''),
                equipmentModel: @json($equipmentModel ?? ''),
                equipmentSerial: @json($equipmentSerial ?? ''),
                monitoringType: @json($monitoringType ?? 'Carga de Fuego Unificada por Área'),
                registeredByHeader: @json($registeredByHeader ?? '')
            },
            photoReportSettings: @json($photoReportSettings ?? ['grid' => '2x3', 'selected_points' => []]),
            registeredByHeader: @json($registeredByHeader ?? '')
        };

        window.MODULE_ID = window.METRIC_FIRE_LOAD_CONFIG.moduleId;
        window.CSRF_TOKEN = window.METRIC_FIRE_LOAD_CONFIG.csrfToken;
        window.ALL_MEASUREMENTS_DATA = window.METRIC_FIRE_LOAD_CONFIG.measurements;
        window.TECHNICAL_HEADER_DATA = window.METRIC_FIRE_LOAD_CONFIG.technicalHeader;
        window.PHOTO_REPORT_INITIAL_SETTINGS = window.METRIC_FIRE_LOAD_CONFIG.photoReportSettings;
        window.REGISTERED_BY_HEADER = window.METRIC_FIRE_LOAD_CONFIG.registeredByHeader;
    </script>

    @metricScript('carga_fuego_unified')
@endpush
