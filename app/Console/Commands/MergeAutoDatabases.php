<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MergeAutoDatabases extends Command
{
    protected $signature = 'auto:merge-databases';
    protected $description = 'Merge auto data from multiple databases into auto_2022';

    private $sources;

    public function __construct()
    {
        parent::__construct();
        
        $this->sources = [
//            ['db_name' => 'host2325_reg2022', 'table_name' => 'auto'],
//            ['db_name' => 'host2325_reg2023', 'table_name' => 'auto'],
//            ['db_name' => 'host2325_reg2023', 'table_name' => 'auto_2022'],
//            ['db_name' => 'host2325_reg2023kaluga', 'table_name' => 'auto'],
//            ['db_name' => 'host2325_reg2023kaluga', 'table_name' => 'auto_old'],
//            ['db_name' => 'host2325_reg2023kaluga', 'table_name' => 'auto_2022'],
//         ['db_name' => 'host2325_reg2024', 'table_name' => 'auto'],
//             ['db_name' => 'host2325_reg2024', 'table_name' => 'auto_2022'],
//            ['db_name' => 'host2325_reg2024', 'table_name' => 'auto_2022_old'],
//            ['db_name' => 'host2325_reg2024', 'table_name' => 'auto_2023'],
//             ['db_name' => 'host2325_reg2024kaluga', 'table_name' => 'auto'],
//            ['db_name' => 'host2325_reg2024kaluga', 'table_name' => 'auto_old'],
//             ['db_name' => 'host2325_reg2024kaluga', 'table_name' => 'auto_2022'],
//            ['db_name' => 'host2325_reg2024kaluga', 'table_name' => 'auto_2022_togliatti'],
['db_name' => 'host2325_reg2025', 'table_name' => 'auto_2022'],
['db_name' => 'host2325_reg2025', 'table_name' => 'auto'],
['db_name' => 'host2325_reg2025kaluga', 'table_name' => 'auto_2022'],
['db_name' => 'host2325_reg2025kaluga', 'table_name' => 'auto'],
['db_name' => 'host2325_reg2026', 'table_name' => 'auto_2022'],
['db_name' => 'host2325_reg2026', 'table_name' => 'auto'],
            // Добавьте другие источники здесь
        ];
    }

    public function handle()
    {
        $this->info('Starting database merge process...');

        // Проверяем существование целевой таблицы
        if (!Schema::hasTable('auto_2022')) {
            $this->error('Target table auto_2022 does not exist!');
            return 1;
        }

        // Колонки целевой таблицы — лишние поля источника (напр. sport license) отбрасываем
        $targetColumns = array_flip(Schema::getColumnListing('auto_2022'));
        $canSyncBan = isset($targetColumns['ban']);

        // Получаем список существующих номеров в auto_2022
        $existingNumbers = DB::table('auto_2022')
            ->pluck('znak_auto')
            ->toArray();

        foreach ($this->sources as $source) {
            $this->info("\nProcessing source: {$source['db_name']}.{$source['table_name']}");
            
            // Создаем уникальное имя подключения для каждой базы
            $connectionName = 'source_' . $source['db_name'];
            
            // Подключаемся к источнику
            config(['database.connections.' . $connectionName => [
                'driver' => 'mysql',
                'host' => env('DB_HOST'),
                'database' => $source['db_name'],
                'username' => env('DB_USERNAME'),
                'password' => env('DB_PASSWORD'),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
                'engine' => null,
            ]]);

            // 1) Обновить ban/ban_reason у уже импортированных (по совпадению znak_auto)
            if ($canSyncBan && !empty($existingNumbers)) {
                $this->syncBanForExisting($connectionName, $source, $existingNumbers);
            }

            // 2) Новые записи: PRIBYL или забаненные
            $newRecords = $this->fetchNewRecords($connectionName, $source, $existingNumbers);

            if ($newRecords->isEmpty()) {
                $this->info("No new records found in {$source['db_name']}.{$source['table_name']}");
                config(['database.connections.' . $connectionName => null]);
                continue;
            }

            $this->info("Found {$newRecords->count()} new records in {$source['db_name']}.{$source['table_name']}");
            
            // Показываем все записи с нужными полями
            $this->info("\nRecords to import:");
            $this->table(
                ['ID', 'Number', 'Mark', 'Model', 'Year', 'Owner', 'Club', 'Rallye', 'Ban'],
                $newRecords->map(function ($record) {
                    return [
                        'id_auto' => $record->id_auto,
                        'znak_auto' => $record->znak_auto,
                        'name_mark_auto' => $record->name_mark_auto,
                        'name_model_auto' => $record->name_model_auto,
                        'year_auto' => $record->year_auto,
                        'name_owner' => $record->name_owner,
                        'name_club' => $record->name_club,
                        'rallye' => isset($record->rallye) ? $record->rallye : 'NO',
                        'ban' => !empty($record->ban) ? 'YES' : 'NO',
                    ];
                })
            );

            if ($this->confirm("Do you want to import these records from {$source['db_name']}.{$source['table_name']}?")) {
                $bar = $this->output->createProgressBar($newRecords->count());
                $bar->start();

                try {
                    DB::beginTransaction();

                    foreach ($newRecords as $record) {
                        $recordArray = $this->prepareRecordForInsert($record, $source, $targetColumns);
                        DB::table('auto_2022')->insert($recordArray);
                        $bar->advance();
                    }

                    DB::commit();
                    $bar->finish();
                    $this->line('');
                    $this->info("Successfully imported records from {$source['db_name']}.{$source['table_name']}");
                    
                    // Обновляем список существующих номеров
                    $existingNumbers = array_merge(
                        $existingNumbers,
                        $newRecords->pluck('znak_auto')->toArray()
                    );
                } catch (\Exception $e) {
                    DB::rollBack();
                    $bar->finish();
                    $this->line('');
                    $this->error("Error importing records from {$source['db_name']}.{$source['table_name']}: " . $e->getMessage());
                }
            } else {
                $this->info("Skipping import from {$source['db_name']}.{$source['table_name']}");
            }

            // Очищаем подключение после использования
            config(['database.connections.' . $connectionName => null]);
        }

        $this->info("\nDatabase merge process completed!");
        return 0;
    }

    /**
     * Новые записи: для auto — PRIBYL или ban=1; для auto_2022 — все отсутствующие.
     */
    private function fetchNewRecords($connectionName, array $source, array $existingNumbers)
    {
        $query = DB::connection($connectionName)
            ->table($source['table_name'])
            ->whereNotIn('znak_auto', $existingNumbers ?: ['']);

        if ($source['table_name'] !== 'auto_2022') {
            $query->where(function ($q) {
                $q->whereIn('status', ['PRIBYL'/*, 'OK', 'OPOZDUN'*/])
                    ->orWhere('ban', 1);
            });
        }

        return $query->get();
    }

    /**
     * У уже импортированных по znak_auto подтянуть ban/ban_reason из источника.
     * Только накладываем бан (и reason): источник с ban=0 не снимает уже стоящий бан.
     */
    private function syncBanForExisting($connectionName, array $source, array $existingNumbers)
    {
        // Не синхронизируем таблицу сама с собой
        if ($source['db_name'] === env('DB_DATABASE') && $source['table_name'] === 'auto_2022') {
            $this->info('Skip ban sync for target table itself.');
            return;
        }

        $sourceHasBan = Schema::connection($connectionName)->hasColumn($source['table_name'], 'ban');
        if (!$sourceHasBan) {
            return;
        }

        // Только записи с баном в источнике — снимать бан чужим ban=0 нельзя
        $sourceRecords = DB::connection($connectionName)
            ->table($source['table_name'])
            ->select(['znak_auto', 'ban', 'ban_reason', 'name_mark_auto', 'name_model_auto', 'name_owner'])
            ->whereIn('znak_auto', $existingNumbers)
            ->where('ban', 1)
            ->get();

        if ($sourceRecords->isEmpty()) {
            return;
        }

        $targets = DB::table('auto_2022')
            ->whereIn('znak_auto', $sourceRecords->pluck('znak_auto')->all())
            ->get(['znak_auto', 'ban', 'ban_reason'])
            ->keyBy('znak_auto');

        $toUpdate = [];
        foreach ($sourceRecords as $src) {
            $target = $targets->get($src->znak_auto);
            if (!$target) {
                continue;
            }

            $srcBan = 1;
            $tgtBan = !empty($target->ban) ? 1 : 0;
            $srcReason = trim((string) ($src->ban_reason ?? ''));
            $tgtReason = trim((string) ($target->ban_reason ?? ''));

            // Нужно: поставить бан, или дополнить/заменить пустой reason, или обновить reason если в источнике он другой и непустой
            $needBan = ($tgtBan !== 1);
            $needReason = ($srcReason !== '' && $srcReason !== $tgtReason);

            if (!$needBan && !$needReason) {
                continue;
            }

            $toUpdate[] = [
                'znak_auto' => $src->znak_auto,
                'name' => trim(($src->name_mark_auto ?? '') . ' ' . ($src->name_model_auto ?? '')),
                'owner' => $src->name_owner ?? '',
                'ban_from' => $tgtBan,
                'ban_to' => $srcBan,
                'reason_from' => $tgtReason,
                // пустой reason из источника не затирает уже заполненный
                'reason_to' => $srcReason !== '' ? $srcReason : $tgtReason,
            ];
        }

        if (empty($toUpdate)) {
            $this->info('No new bans to apply from this source.');
            return;
        }

        $this->info("\nFound " . count($toUpdate) . " already imported records to apply ban from source:");
        $this->table(
            ['Number', 'Car', 'Owner', 'Ban now', 'Ban src', 'Reason now', 'Reason src'],
            array_map(function ($row) {
                return [
                    $row['znak_auto'],
                    $row['name'],
                    $row['owner'],
                    $row['ban_from'] ? 'YES' : 'NO',
                    $row['ban_to'] ? 'YES' : 'NO',
                    mb_substr($row['reason_from'], 0, 40),
                    mb_substr($row['reason_to'], 0, 40),
                ];
            }, $toUpdate)
        );

        if (!$this->confirm("Apply ban/ban_reason from {$source['db_name']}.{$source['table_name']}? (will not unban)")) {
            $this->info('Skipping ban sync.');
            return;
        }

        try {
            DB::beginTransaction();
            foreach ($toUpdate as $row) {
                DB::table('auto_2022')
                    ->where('znak_auto', $row['znak_auto'])
                    ->update([
                        'ban' => 1,
                        'ban_reason' => $row['reason_to'] !== '' ? $row['reason_to'] : null,
                    ]);
            }
            DB::commit();
            $this->info('Ban fields applied for ' . count($toUpdate) . ' records.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Error updating ban fields: ' . $e->getMessage());
        }
    }

    private function prepareRecordForInsert($record, array $source, array $targetColumns)
    {
        $recordArray = (array) $record;

        $recordArray['source'] = "{$source['db_name']}.{$source['table_name']}";
        unset($recordArray['id_auto']);
        $recordArray['rallye'] = trim($recordArray['rallye'] ?? '');
        if (empty($recordArray['rallye'])) {
            $recordArray['rallye'] = 'NO';
        }
        unset($recordArray['phone_shturman']);
        unset($recordArray['about']);

        if (array_key_exists('ban', $recordArray)) {
            $recordArray['ban'] = !empty($recordArray['ban']) ? 1 : 0;
        }

        $allowedOpyt = ['MASTER', 'AMATEUR', 'LADA', ''];
        $opyt = isset($recordArray['opyt_rally']) ? trim((string) $recordArray['opyt_rally']) : '';
        $recordArray['opyt_rally'] = in_array($opyt, $allowedOpyt, true) ? $opyt : '';

        foreach ([
            'birthdate_pilot',
            'birthdate_shturman',
            'pilot_sport_license_birthdate',
            'reg_rally_date',
            'pay_rally_date',
        ] as $dateField) {
            if (array_key_exists($dateField, $recordArray) && $recordArray[$dateField] === '') {
                $recordArray[$dateField] = null;
            }
        }

        return array_intersect_key($recordArray, $targetColumns);
    }
}
