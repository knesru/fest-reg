<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncBanToAuto extends Command
{
    protected $signature = 'auto:sync-ban-to-auto';
    protected $description = 'Copy ban and ban_reason from auto_2022 into auto (confirm each record)';

    public function handle()
    {
        if (!Schema::hasTable('auto_2022') || !Schema::hasTable('auto')) {
            $this->error('Tables auto_2022 and/or auto do not exist!');
            return 1;
        }

        foreach (['ban', 'ban_reason'] as $column) {
            if (!Schema::hasColumn('auto_2022', $column) || !Schema::hasColumn('auto', $column)) {
                $this->error("Column {$column} is missing in auto_2022 or auto!");
                return 1;
            }
        }

        $this->info('Looking for auto rows that need ban/ban_reason from auto_2022...');

        $candidates = DB::table('auto_2022 as a22')
            ->join('auto as a', 'a.znak_auto', '=', 'a22.znak_auto')
            ->where(function ($q) {
                $q->whereRaw('IFNULL(a.ban, 0) <> IFNULL(a22.ban, 0)')
                    ->orWhereRaw('IFNULL(a.ban_reason, "") <> IFNULL(a22.ban_reason, "")');
            })
            ->orderBy('a.znak_auto')
            ->get([
                'a.id_auto',
                'a.znak_auto',
                'a.name_mark_auto',
                'a.name_model_auto',
                'a.name_owner',
                'a.ban as auto_ban',
                'a.ban_reason as auto_ban_reason',
                'a22.ban as src_ban',
                'a22.ban_reason as src_ban_reason',
                'a22.source as src_source',
            ]);

        if ($candidates->isEmpty()) {
            $this->info('Nothing to update: ban fields already match for all linked cars.');
            return 0;
        }

        $this->info('Found ' . $candidates->count() . ' record(s) with different ban fields.');

        $updated = 0;
        $skipped = 0;

        foreach ($candidates as $row) {
            $this->line('');
            $this->table(
                ['Field', 'Value'],
                [
                    ['id_auto', $row->id_auto],
                    ['znak_auto', $row->znak_auto],
                    ['car', trim(($row->name_mark_auto ?? '') . ' ' . ($row->name_model_auto ?? ''))],
                    ['owner', $row->name_owner],
                    ['auto.ban', !empty($row->auto_ban) ? 'YES' : 'NO'],
                    ['auto.ban_reason', $row->auto_ban_reason ?: ''],
                    ['auto_2022.ban', !empty($row->src_ban) ? 'YES' : 'NO'],
                    ['auto_2022.ban_reason', $row->src_ban_reason ?: ''],
                    ['auto_2022.source', $row->src_source ?: ''],
                ]
            );

            if (!$this->confirm("Apply ban/ban_reason from auto_2022 to auto for {$row->znak_auto}?")) {
                $skipped++;
                $this->info('Skipped.');
                continue;
            }

            try {
                DB::table('auto')
                    ->where('id_auto', $row->id_auto)
                    ->update([
                        'ban' => !empty($row->src_ban) ? 1 : 0,
                        'ban_reason' => ($row->src_ban_reason !== null && $row->src_ban_reason !== '')
                            ? $row->src_ban_reason
                            : null,
                    ]);
                $updated++;
                $this->info('Updated.');
            } catch (\Exception $e) {
                $this->error('Error updating ' . $row->znak_auto . ': ' . $e->getMessage());
            }
        }

        $this->line('');
        $this->info("Done. Updated: {$updated}, skipped: {$skipped}.");
        return 0;
    }
}
