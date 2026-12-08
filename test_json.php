<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$controller = new App\Http\Controllers\RuidoOcupacionalController();
foreach (App\Models\MeasurementModule::all() as $m) {
    // Call controller logic to get $measurements
    $reflection = new ReflectionClass($controller);
    $method = $reflection->getMethod('index');
    // We can run index
    try {
        $view = $controller->index($m->id);
        $data = $view->getData();
        $meas = $data['measurements'] ?? null;
        $encoded = json_encode($meas);
        if ($encoded === false) {
            echo "MODULE {$m->id} json_encode FAILED: " . json_last_error_msg() . "\n";
        } else {
            // echo "Module {$m->id} OK\n";
        }
    } catch (\Throwable $e) {
        // ignore
    }
}
echo "Checked all modules for json_encode.\n";
