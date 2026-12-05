<?php

namespace App\Services\Ml;

use App\Exceptions\EngineUnavailableException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Engine opsional: memanggil ml/predict.py (scikit-learn Gradient Boosting)
 * lewat proses terpisah. Data dikirim via stdin (JSON), hasil dibaca dari stdout.
 */
final class PythonEngine implements Engine
{
    public function name(): string
    {
        return 'Gradient Boosting (Python)';
    }

    public function version(): string
    {
        return 'py-gbr-v1';
    }

    public function run(array $series, array $horizons, int $testDays): array
    {
        $script = base_path('ml/predict.py');
        if (!is_file($script)) {
            throw new EngineUnavailableException('Script ml/predict.py tidak ditemukan.');
        }

        $payload = json_encode([
            'series' => array_values($series),
            'horizons' => array_values($horizons),
            'test_days' => $testDays,
        ]);

        try {
            $process = new Process([(string) config('stocksense.python_bin', 'python'), $script]);
            $process->setInput($payload);
            $process->setTimeout((float) config('stocksense.python_timeout', 90));
            $process->run();
        } catch (Throwable $e) {
            throw new EngineUnavailableException('Python tidak dapat dijalankan: ' . $e->getMessage(), 0, $e);
        }

        if (!$process->isSuccessful()) {
            $err = trim($process->getErrorOutput()) ?: 'kode keluar ' . $process->getExitCode();
            throw new EngineUnavailableException('Script Python gagal: ' . mb_substr($err, 0, 400));
        }

        $json = json_decode($process->getOutput(), true);
        if (!is_array($json) || !isset($json['horizons']) || !is_array($json['horizons'])) {
            throw new EngineUnavailableException('Keluaran script Python tidak valid.');
        }

        $horizonsOut = [];
        foreach ($json['horizons'] as $h => $data) {
            $horizonsOut[(int) $h] = [
                'predicted_return' => (float) $data['predicted_return'],
                'evaluations' => $data['evaluations'] ?? [],
            ];
        }

        return [
            'training_period' => (string) ($json['training_period'] ?? ''),
            'horizons' => $horizonsOut,
        ];
    }
}
