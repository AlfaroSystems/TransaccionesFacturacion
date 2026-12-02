<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Comprador escrito a mano en la venta (nombre, apellido, teléfono, correo) y ubicación
 * geográfica del receptor para el Crédito Fiscal. La venta deja de exigir un cliente de la
 * lista: por eso id_customer pasa a ser opcional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('buyer_first_name', 100)->nullable()->after('id_customer');
            $table->string('buyer_last_name', 100)->nullable()->after('buyer_first_name');
            $table->string('buyer_phone', 30)->nullable()->after('buyer_last_name');
            $table->string('buyer_email')->nullable()->after('buyer_phone');

            $table->foreignId('receptor_id_department')->nullable()->after('receptor_address')->constrained('departments', 'id_department')->nullOnDelete();
            $table->foreignId('receptor_id_municipality')->nullable()->after('receptor_id_department')->constrained('municipalities', 'id_municipality')->nullOnDelete();
            $table->foreignId('receptor_id_district')->nullable()->after('receptor_id_municipality')->constrained('districts', 'id_district')->nullOnDelete();
        });

        // La venta ya no se liga obligatoriamente a un cliente de la lista
        DB::statement('ALTER TABLE sales ALTER COLUMN id_customer DROP NOT NULL');
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('receptor_id_department');
            $table->dropConstrainedForeignId('receptor_id_municipality');
            $table->dropConstrainedForeignId('receptor_id_district');
            $table->dropColumn(['buyer_first_name', 'buyer_last_name', 'buyer_phone', 'buyer_email']);
        });

        DB::statement('ALTER TABLE sales ALTER COLUMN id_customer SET NOT NULL');
    }
};
