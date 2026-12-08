<?php

namespace Database\Seeders;

use App\Models\FingerAccess;
use Illuminate\Database\Seeder;

class FingerAccessSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'unit' => 'GBB Penicillin',
                'kode_ruangan' => 'R.135A',
                'nama_ruangan' => 'VACANT',
                'ip_address' => '192.168.202.24',
            ],
            [
                'unit' => 'GBB Penicillin',
                'kode_ruangan' => 'R.140',
                'nama_ruangan' => 'PRINTED MATERIAL STORAGE AREA',
                'ip_address' => '192.168.202.23',
            ],
            [
                'unit' => 'GBB Penicillin',
                'kode_ruangan' => 'R.134',
                'nama_ruangan' => 'REJECTED MATERIAL STORAGE',
                'ip_address' => '192.168.202.21',
            ],
            [
                'unit' => 'GBB Penicillin',
                'kode_ruangan' => 'R.138',
                'nama_ruangan' => 'POLYCELLO STORAGE',
                'ip_address' => '192.168.202.22',
            ],
            [
                'unit' => 'GBB Penicillin',
                'kode_ruangan' => 'R.133',
                'nama_ruangan' => 'Loker GBB PCL LT.1',
                'ip_address' => '192.168.202.36',
            ],
        ];

        foreach ($data as $row) {
            FingerAccess::updateOrCreate(
                ['ip_address' => $row['ip_address']],
                [
                    'unit' => $row['unit'],
                    'kode_ruangan' => $row['kode_ruangan'],
                    'nama_ruangan' => $row['nama_ruangan'],
                    'status' => 'unknown',
                ]
            );
        }
    }
}
