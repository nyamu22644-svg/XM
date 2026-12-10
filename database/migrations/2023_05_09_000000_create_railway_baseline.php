<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $path = database_path('schema/railway-baseline.json');
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Unable to read the Railway schema baseline.');
        }

        $baseline = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($baseline)
            || !isset($baseline['tables'], $baseline['migrations'])
            || !is_array($baseline['tables'])
            || !is_array($baseline['migrations'])) {
            throw new UnexpectedValueException('The Railway schema baseline has an invalid shape.');
        }

        $protectedTables = ['migrations', 'personal_access_tokens', 'multi_levels', 'socials'];

        foreach ($baseline['tables'] as $table) {
            if (!is_array($table) || !isset($table['name'], $table['create'])) {
                throw new UnexpectedValueException('The Railway schema baseline contains an invalid table definition.');
            }

            $name = $table['name'];
            $create = $table['create'];

            if (!is_string($name)
                || !is_string($create)
                || in_array($name, $protectedTables, true)
                || !preg_match('/^CREATE TABLE IF NOT EXISTS `([^`]+)`\s*\(/i', $create, $matches)
                || $matches[1] !== $name
                || preg_match('/^\s*INSERT\b/im', $create)) {
                throw new UnexpectedValueException('The Railway schema baseline contains an unsafe table definition.');
            }

            if (!Schema::hasTable($name)) {
                DB::unprepared($create);
            }
        }

        $recorded = array_fill_keys(DB::table('migrations')->pluck('migration')->all(), true);
        $missingMigrations = [];

        foreach ($baseline['migrations'] as $migration) {
            if (!is_array($migration)
                || !isset($migration['migration'], $migration['batch'])
                || !is_string($migration['migration'])
                || !is_int($migration['batch'])) {
                throw new UnexpectedValueException('The Railway schema baseline contains an invalid migration record.');
            }

            if (!isset($recorded[$migration['migration']])) {
                $missingMigrations[] = [
                    'migration' => $migration['migration'],
                    'batch' => $migration['batch'],
                ];
            }
        }

        if ($missingMigrations !== []) {
            DB::table('migrations')->insert($missingMigrations);
        }
    }

    public function down(): void
    {
        throw new LogicException('The Railway baseline is additive and cannot be rolled back safely.');
    }
};
