<?php

use App\Support\AesCrypto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obat', function (Blueprint $table) {
            $table->text('harga_beli')->change();
        });

        Schema::table('obat_batch', function (Blueprint $table) {
            $table->text('supplier')->nullable()->change();
            $table->text('harga_beli')->nullable()->change();
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->text('total_bayar')->change();
            $table->text('kembalian')->change();
        });

        DB::table('obat')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                if ($row->harga_beli !== null && $row->harga_beli !== '' && AesCrypto::decrypt((string) $row->harga_beli) === null) {
                    DB::table('obat')->where('id', $row->id)->update([
                        'harga_beli' => AesCrypto::encrypt((string) $row->harga_beli),
                    ]);
                }
            }
        });

        DB::table('obat_batch')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $upd = [];
                if ($row->supplier !== null && $row->supplier !== '' && AesCrypto::decrypt((string) $row->supplier) === null) {
                    $upd['supplier'] = AesCrypto::encrypt((string) $row->supplier);
                }
                if ($row->harga_beli !== null && $row->harga_beli !== '' && AesCrypto::decrypt((string) $row->harga_beli) === null) {
                    $upd['harga_beli'] = AesCrypto::encrypt((string) $row->harga_beli);
                }
                if ($upd !== []) {
                    DB::table('obat_batch')->where('id', $row->id)->update($upd);
                }
            }
        });

        DB::table('transaksi')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $upd = [];
                if ($row->total_bayar !== null && $row->total_bayar !== '' && AesCrypto::decrypt((string) $row->total_bayar) === null) {
                    $upd['total_bayar'] = AesCrypto::encrypt((string) $row->total_bayar);
                }
                if ($row->kembalian !== null && $row->kembalian !== '' && AesCrypto::decrypt((string) $row->kembalian) === null) {
                    $upd['kembalian'] = AesCrypto::encrypt((string) $row->kembalian);
                }
                if ($upd !== []) {
                    DB::table('transaksi')->where('id', $row->id)->update($upd);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('obat')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $dec = AesCrypto::decrypt((string) $row->harga_beli);
                if ($dec !== null) {
                    DB::table('obat')->where('id', $row->id)->update(['harga_beli' => (int) $dec]);
                }
            }
        });

        DB::table('obat_batch')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $upd = [];
                if (($decSup = AesCrypto::decrypt((string) $row->supplier)) !== null) {
                    $upd['supplier'] = $decSup;
                }
                if (($decBeli = AesCrypto::decrypt((string) $row->harga_beli)) !== null) {
                    $upd['harga_beli'] = (int) $decBeli;
                }
                if ($upd !== []) {
                    DB::table('obat_batch')->where('id', $row->id)->update($upd);
                }
            }
        });

        DB::table('transaksi')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $upd = [];
                if (($decBayar = AesCrypto::decrypt((string) $row->total_bayar)) !== null) {
                    $upd['total_bayar'] = (int) $decBayar;
                }
                if (($decKembali = AesCrypto::decrypt((string) $row->kembalian)) !== null) {
                    $upd['kembalian'] = (int) $decKembali;
                }
                if ($upd !== []) {
                    DB::table('transaksi')->where('id', $row->id)->update($upd);
                }
            }
        });

        Schema::table('obat', function (Blueprint $table) {
            $table->integer('harga_beli')->change();
        });

        Schema::table('obat_batch', function (Blueprint $table) {
            $table->string('supplier', 100)->nullable()->change();
            $table->integer('harga_beli')->nullable()->change();
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->integer('total_bayar')->change();
            $table->integer('kembalian')->change();
        });
    }
};