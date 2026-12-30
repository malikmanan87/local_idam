<?php

namespace App\Controllers;

use App\Libraries\UnitScope;
use App\Models\SpecimensModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $specimenModel = new SpecimensModel();
        $db = \Config\Database::connect();

        // ============================================================
        // ROLE-BASED SESSION FILTERING
        // ============================================================
        $sessionUnitIds = UnitScope::ids();

        // Helper: tapis query ikut skop unit (RBM-196: termasuk Unit View Admin)
        $applyUnitFilter = function ($query, $unitColumn = 'specimens.units_id') use ($sessionUnitIds) {
            if (UnitScope::restricted()) {
                if (!empty($sessionUnitIds)) {
                    $query->whereIn($unitColumn, $sessionUnitIds);
                } else {
                    $query->where($unitColumn, 0); // Sekat semua jika tiada unit
                }
            }
            return $query;
        };

        // Total specimens by duration (include active + disposed)
        $durationQuery = $specimenModel
            ->select('c.duration_id, COUNT(*) as total')
            ->join('containers c', 'specimens.container_id = c.container_id')
            ->groupBy('c.duration_id');
        $applyUnitFilter($durationQuery);
        $countsByDuration = $durationQuery->findAll();

        $durationMap = [1 => 0, 4 => 0, 2 => 0, 3 => 0, 5 => 0];
        foreach ($countsByDuration as $row) {
            if (isset($durationMap[$row['duration_id']])) {
                $durationMap[$row['duration_id']] = (int) $row['total'];
            }
        }

        // Total count
        $totalSpecimens = array_sum($durationMap);

        // Total specimens registered this year
        $totalThisYearQuery = $specimenModel
            ->select('COUNT(*) as total')
            ->where('YEAR(created_at)', date('Y'));
        $applyUnitFilter($totalThisYearQuery, 'specimens.units_id');
        $totalSpecimensThisYear = (int) $totalThisYearQuery->first()['total'];

        // Specimens by status
        $statusQuery = $specimenModel
            ->select('status, COUNT(*) as total')
            ->groupBy('status');
        $applyUnitFilter($statusQuery);
        $countsByStatusRaw = $statusQuery->findAll();

        $countsByStatus = [
            'Cancelled' => 0,
            'Active'    => 0,
            'Disposed'  => 0
        ];

        foreach ($countsByStatusRaw as $row) {
            $statusValue = (int)$row['status'];
            if ($statusValue === 0) {
                $countsByStatus['Cancelled'] = (int)$row['total'];
            } elseif ($statusValue === 1) {
                $countsByStatus['Active'] = (int)$row['total'];
            } elseif ($statusValue === 2) {
                $countsByStatus['Disposed'] = (int)$row['total'];
            }
        }

        // Specimens disposed today
        $disposedTodayQuery = $specimenModel
            ->select('COUNT(*) as total')
            ->where('status', 2)
            ->where('DATE(disposed_at)', date('Y-m-d'));
        $applyUnitFilter($disposedTodayQuery, 'specimens.units_id');
        $disposedToday = (int) $disposedTodayQuery->first()['total'];

        // Specimens by storage (Active storages only)
        $storageQuery = $specimenModel
            ->select('st.storage_name, COUNT(*) as total')
            ->join('containers c', 'specimens.container_id = c.container_id')
            ->join('storages st', 'c.storage_id = st.storage_id')
            ->where('st.status', 1)
            ->groupBy('st.storage_name');
        $applyUnitFilter($storageQuery);
        $countsByStorageRaw = $storageQuery->findAll();

        $countsByStorage = [];
        foreach ($countsByStorageRaw as $row) {
            $countsByStorage[$row['storage_name']] = (int) $row['total'];
        }

        // Daily registrations last 7 days
        $dailyQuery = $specimenModel
            ->select('DATE(created_at) as reg_date, COUNT(*) as total')
            ->where('created_at >=', date('Y-m-d', strtotime('-6 days')))
            ->groupBy('DATE(created_at)')
            ->orderBy('reg_date', 'ASC');
        $applyUnitFilter($dailyQuery);
        $dailyRegistrationsRaw = $dailyQuery->findAll();

        $dailyRegistrations = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $dailyRegistrations[$date] = 0;
        }
        foreach ($dailyRegistrationsRaw as $row) {
            if (isset($dailyRegistrations[$row['reg_date']])) {
                $dailyRegistrations[$row['reg_date']] = (int) $row['total'];
            }
        }

        $dailyRegistrationsDisplay = [];
        foreach ($dailyRegistrations as $dateKey => $count) {
            $dailyRegistrationsDisplay[date('d M', strtotime($dateKey))] = $count;
        }

        // Ready to Dispose (eligible specimens)
        $readyQuery = $specimenModel
            ->select('c.duration_id, COUNT(*) as total')
            ->join('containers c', 'specimens.container_id = c.container_id')
            ->where('specimens.status', 1)
            ->where("( (c.duration_id = 1 AND specimens.created_at <= '" . date('Y-m-d H:i:s', strtotime('-6 days')) . "') 
                    OR (c.duration_id = 4 AND specimens.created_at <= '" . date('Y-m-d H:i:s', strtotime('-13 days')) . "')
                    OR (c.duration_id = 2 AND specimens.created_at <= '" . date('Y-m-d H:i:s', strtotime('-13 days')) . "')
                    OR (c.duration_id = 3 AND specimens.created_at <= '" . date('Y-m-d H:i:s', strtotime('-20 days')) . "')
                    OR (c.duration_id = 5 AND specimens.expiry_date IS NOT NULL AND specimens.expiry_date <= '" . date('Y-m-d H:i:s') . "') )")
            ->groupBy('c.duration_id');
        $applyUnitFilter($readyQuery);
        $readyDisposeRaw = $readyQuery->findAll();

        $readyDispose = [1 => 0, 4 => 0, 2 => 0, 3 => 0, 5 => 0];
        foreach ($readyDisposeRaw as $row) {
            if (isset($readyDispose[$row['duration_id']])) {
                $readyDispose[$row['duration_id']] = (int) $row['total'];
            }
        }

        // Resolve unit label for dashboard title
        if (!UnitScope::restricted()) {
            $unitLabel = 'All Units';
        } elseif (!empty($sessionUnitIds)) {
            $unitNames = $db->table('units')
                ->select('units_name')
                ->whereIn('units_id', $sessionUnitIds)
                ->get()->getResultArray();
            $unitLabel = implode(' / ', array_column($unitNames, 'units_name'));
        } else {
            $unitLabel = 'Unassigned';
        }

        return view('/dashboard', [
            'countsByDuration'   => $durationMap,
            'totalSpecimens'     => $totalSpecimens,
            'totalSpecimensThisYear' => $totalSpecimensThisYear,
            'countsByStatus'     => $countsByStatus,
            'countsByStorage'    => $countsByStorage,
            'dailyRegistrations' => $dailyRegistrationsDisplay,
            'readyDispose'       => $readyDispose,
            'unitLabel'          => $unitLabel,
            'disposedToday'      => $disposedToday,
        ]);
    }
}
