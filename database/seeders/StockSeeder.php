<?php

namespace Database\Seeders;

use App\Models\Stock;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    public const STOCKS = [
        ['BBCA', 'Bank Central Asia Tbk', 'Keuangan', 9000],
        ['BBRI', 'Bank Rakyat Indonesia (Persero) Tbk', 'Keuangan', 4500],
        ['BMRI', 'Bank Mandiri (Persero) Tbk', 'Keuangan', 6000],
        ['BBNI', 'Bank Negara Indonesia (Persero) Tbk', 'Keuangan', 5000],
        ['TLKM', 'Telkom Indonesia (Persero) Tbk', 'Infrastruktur', 3300],
        ['ASII', 'Astra International Tbk', 'Industri', 5000],
        ['UNVR', 'Unilever Indonesia Tbk', 'Barang Konsumen', 2500],
        ['ICBP', 'Indofood CBP Sukses Makmur Tbk', 'Barang Konsumen', 10500],
        ['INDF', 'Indofood Sukses Makmur Tbk', 'Barang Konsumen', 7000],
        ['KLBF', 'Kalbe Farma Tbk', 'Kesehatan', 1500],
        ['ADRO', 'Alamtri Resources Indonesia Tbk', 'Energi', 2500],
        ['ANTM', 'Aneka Tambang Tbk', 'Bahan Baku', 1700],
        ['GOTO', 'GoTo Gojek Tokopedia Tbk', 'Teknologi', 70],
        ['PGAS', 'Perusahaan Gas Negara Tbk', 'Energi', 1500],
        ['CPIN', 'Charoen Pokphand Indonesia Tbk', 'Barang Konsumen', 4800],
    ];

    public function run(): void
    {
        foreach (self::STOCKS as [$symbol, $name, $sector]) {
            Stock::updateOrCreate(
                ['symbol' => $symbol],
                [
                    'company_name' => $name,
                    'sector' => $sector,
                    'description' => "Saham {$name} (kode {$symbol}) yang tercatat di Bursa Efek Indonesia.",
                ]
            );
        }
    }
}
